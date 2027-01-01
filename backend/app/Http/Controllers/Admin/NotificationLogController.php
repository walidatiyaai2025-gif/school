<?php

namespace App\Http\Controllers\Admin;

use App\Services\FcmSender;
use App\Support\AdminGrid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class NotificationLogController
{
    public function index(Request $request, FcmSender $fcm)
    {
        // The shared pager echoes query values into hidden fields. Reject unknown inputs.
        abort_if($request->except('type', 'status', 'from', 'to', 'test', 'panel', 'lang',
            'notifications_page', 'size_notifications_page'), 422);
        $filters = $request->validate([
            'type' => 'nullable|in:daily_fact,campaign,test',
            'status' => 'nullable|in:sent_only,has_failures,all',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
            'test' => 'sometimes|boolean',
        ]);
        $includeTests = $request->boolean('test', true);
        $query = DB::table('notification_sends');
        if ($filters['type'] ?? null) {
            $query->where('event_type', $filters['type']);
        }
        if (!$includeTests) {
            $query->where('is_test', false);
        }
        if (($filters['status'] ?? null) === 'sent_only') {
            $query->where('sent_count', '>', 0)->whereColumn('sent_count', 'total_targets');
        } elseif (($filters['status'] ?? null) === 'has_failures') {
            $query->where('failed_count', '>', 0);
        }
        if ($filters['from'] ?? null) {
            $query->where('started_at', '>=', $filters['from'].' 00:00:00');
        }
        if ($filters['to'] ?? null) {
            $query->where('started_at', '<=', $filters['to'].' 23:59:59');
        }
        $items = $query->orderByDesc('started_at')->orderByDesc('id')
            ->paginate(AdminGrid::size($request, 'notifications_page'), ['*'], 'notifications_page')->withQueryString();
        $today = DB::table('notification_sends')->where('started_at', '>=', today())->where('started_at', '<', today()->addDay())
            ->selectRaw('COUNT(*) AS sends, COALESCE(SUM(sent_count), 0) AS sent, COALESCE(SUM(failed_count), 0) AS failed')->first();
        $retryableSends = DB::table('notification_send_targets')->where('status', 'failed')
            ->where('retryable', true)->distinct()->count('notification_send_id');

        // Project only the masked ID and readiness flags. No token or hash goes to Blade.
        $devices = DB::table('device_registrations')->orderByDesc('last_seen_at')->orderByDesc('id')
            ->select('id', 'platform', 'app_version', 'locale', 'country_code', 'last_seen_at', 'is_test_device',
                'test_label', 'notifications_enabled', 'push_opt_in', 'push_token_invalid_at')
            ->selectRaw('SUBSTR(installation_id, 1, 8) AS masked_id, fcm_token IS NOT NULL AS has_token');
        $recent = (clone $devices)->limit(25)->get();
        $marked = $devices->where('is_test_device', true)->get();
        $configured = $fcm->isConfigured();

        return view('admin.notifications', compact('items', 'today', 'retryableSends', 'recent', 'marked', 'configured', 'filters', 'includeTests'));
    }

    public function show(Request $request, int $send, FcmSender $fcm)
    {
        abort_if($request->except('status', 'panel', 'lang', 'targets_page', 'size_targets_page'), 422);
        $item = DB::table('notification_sends as s')->leftJoin('users as u', 's.attempted_by', '=', 'u.id')
            ->where('s.id', $send)->first(['s.*', 'u.name as operator']);
        abort_unless($item, 404);
        $status = $request->validate(['status' => 'nullable|in:queued,sent,failed,skipped'])['status'] ?? null;
        $query = DB::table('notification_send_targets as t')->where('t.notification_send_id', $send);
        $retryable = (clone $query)->where('t.status', 'failed')->where('t.retryable', true)->count();
        $allInvalid = $item->failed_count > 0 && !$retryable && (clone $query)->where('t.status', 'failed')
            ->whereIn('t.error_code', ['UNREGISTERED', 'INVALID_ARGUMENT'])->count() === $item->failed_count;
        $targets = $query->join('device_registrations as d', 'd.id', '=', 't.device_registration_id')
            ->select('t.*', 'd.platform', 'd.app_version', 'd.locale', 'd.country_code', 'd.last_seen_at', 'd.push_token_invalid_at')
            ->selectRaw('SUBSTR(d.installation_id, 1, 8) AS masked_id')
            ->when($status, fn ($q) => $q->where('t.status', $status))
            ->orderBy('t.status')->orderBy('t.id')
            ->paginate(AdminGrid::size($request, 'targets_page'), ['*'], 'targets_page')->withQueryString();
        $history = DB::table('notification_send_attempts')->whereIn('notification_send_target_id', $targets->pluck('id'))
            ->orderBy('attempt_no')->get()->groupBy('notification_send_target_id');
        $configured = $fcm->isConfigured();

        return view('admin.notification-send', compact('item', 'targets', 'history', 'retryable', 'allInvalid', 'status', 'configured'));
    }
}

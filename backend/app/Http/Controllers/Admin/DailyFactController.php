<?php

namespace App\Http\Controllers\Admin;

use App\Jobs\DispatchDailyFactPush;
use App\Support\AdminGrid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class DailyFactController
{
    public const LOCALES = ['ar','en','id','hi','pt-BR','es-419','vi','bn','tr','ur','th','fr','de','fil'];
    public const LIMITS = ['question'=>140, 'teaser'=>160, 'body'=>900, 'deeper'=>3000];
    public const CATEGORIES = [
        'science'=>['علوم','Science'], 'history'=>['تاريخ','History'],
        'language'=>['لغة','Language'], 'geography'=>['جغرافيا','Geography'],
        'math'=>['رياضيات','Math'], 'nature'=>['طبيعة','Nature'],
    ];

    public function index(Request $request)
    {
        $start = today();
        $dates = DB::table('daily_facts')->where('enabled', true)
            ->whereBetween('publish_date', [$start->toDateString(), $start->copy()->addDays(13)->toDateString()])
            ->pluck('id', 'publish_date');
        $coverage = [];
        for ($i = 0; $i < 14; $i++) {
            $date = $start->copy()->addDays($i)->toDateString();
            $coverage[] = ['date'=>$date, 'has_fact'=>$dates->has($date), 'fact_id'=>$dates->get($date)];
        }
        $size = AdminGrid::size($request);
        $query = DB::table('daily_facts')->orderByDesc('publish_date')->orderByDesc('id');
        // Coverage links must reach the correct page even with multiple drafts on one date.
        $target = $request->integer('edit');
        $page = null;
        if ($target && ($row = DB::table('daily_facts')->find($target))) {
            $ahead = DB::table('daily_facts')->where('publish_date', '>', $row->publish_date)
                ->orWhere(fn ($q) => $q->where('publish_date', $row->publish_date)->where('id', '>', $target))->count();
            $page = intdiv($ahead, $size) + 1;
        }
        $items = $query->paginate($size, ['*'], 'page', $page)->appends($request->except('edit','page','date'));
        $settings = DB::table('daily_fact_settings')->find(1);
        $sends = DB::table('notification_sends')->where('event_type', 'daily_fact')
            ->whereIn('daily_fact_id', $items->pluck('id'))
            ->get(['id', 'daily_fact_id', 'sent_count', 'failed_count'])->keyBy('daily_fact_id');
        return view('admin.daily-facts', compact('items','settings','coverage','sends'));
    }

    public function settings(Request $request)
    {
        $current = DB::table('daily_fact_settings')->find(1);
        $request->mergeIfMissing([
            'push_enabled' => $current->push_enabled ?? true,
            'push_time' => $current->push_time ?? '09:00',
            'push_timezone' => $current->push_timezone ?? 'Asia/Kuwait',
        ]);
        $data = $request->validate([
            'enabled'=>'required|boolean', 'archive_days'=>'required|integer|between:7,90',
            'push_enabled'=>'required|boolean',
            'push_time'=>'required|date_format:H:i',
            'push_timezone'=>['required','string','max:64',Rule::in(timezone_identifiers_list())],
        ]);
        DB::table('daily_fact_settings')->where('id', 1)->update($data);
        // Enabling push (or moving its time earlier) can make today's fact
        // due right now; the dispatcher is idempotent.
        $this->dispatchPush();
        return back()->with('ok', 'Fact settings saved.');
    }

    private function dispatchPush(): void
    {
        try {
            DispatchDailyFactPush::dispatch();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function save(Request $request, ?int $fact = null)
    {
        $request->mergeIfMissing(['link_url'=>null]);
        $rules = [
            'publish_date'=>'required|date_format:Y-m-d',
            'category'=>['nullable','string','max:32',Rule::in(array_keys(self::CATEGORIES))],
            'source_url'=>'required|string|max:2048|url:https',
            'link_url'=>'nullable|string|max:2048|url:https',
            'enabled'=>'required|boolean',
            'translations'=>['required','array:'.implode(',', self::LOCALES)],
        ];
        foreach (self::LOCALES as $locale) {
            $required = in_array($locale, ['ar','en'], true);
            $rules["translations.$locale"] = ($required ? 'required' : 'sometimes').'|array:'.implode(',', array_keys(self::LIMITS)).',link_text';
            $rules["translations.$locale.link_text"] = [
                Rule::requiredIf($required && $request->filled('link_url')),
                'nullable', 'string', 'max:100', 'prohibited_if:link_url,null',
            ];
            foreach (self::LIMITS as $key => $limit) {
                $rules["translations.$locale.$key"] = ($required ? 'required' : 'nullable')."|string|max:$limit";
            }
        }
        $data = $request->validate($rules);
        $data['translations'] = json_encode($data['translations'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $data['updated_at'] = now();
        DB::transaction(function () use ($data, $fact) {
            // Serialize writers even when an empty date has no row to lock.
            DB::table('daily_fact_settings')->where('id', 1)->lockForUpdate()->firstOrFail();
            $existing = $fact !== null ? DB::table('daily_facts')->find($fact) : null;
            if ($fact !== null) {
                abort_unless($existing, 404);
            }
            if ($data['enabled'] && DB::table('daily_facts')->where('enabled', true)
                ->where('publish_date', $data['publish_date'])
                ->when($fact !== null, fn ($q) => $q->where('id', '!=', $fact))->exists()) {
                throw ValidationException::withMessages(['publish_date'=>'That date already has a published fact']);
            }
            if ($fact === null) {
                DB::table('daily_facts')->insert($data + ['created_at'=>now()]);
            } else {
                // Rescheduling to another date re-arms the push for the new
                // date; editing content on the same date never re-sends.
                if ($existing->publish_date !== $data['publish_date']) {
                    $data['push_dispatched_at'] = null;
                    DB::table('daily_fact_push_deliveries')->where('daily_fact_id', $fact)->delete();
                }
                DB::table('daily_facts')->where('id', $fact)->update($data);
            }
        }, 3);
        // A fact saved for today (or an enabled fact whose time has come)
        // pushes immediately; future facts wait for their scheduled time.
        $this->dispatchPush();
        return back()->with('ok', 'Fact saved.');
    }

    public function destroy(int $fact)
    {
        abort_unless(DB::table('daily_facts')->where('id', $fact)->delete(), 404);
        return back()->with('ok', 'Fact deleted.');
    }
}

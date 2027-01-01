<?php

namespace App\Http\Controllers\Admin;

use App\Models\DeviceRegistration;
use Illuminate\Http\Request;

final class TestDeviceController
{
    public function update(Request $request)
    {
        abort_if($request->except('_token', 'device_id', 'action', 'test_label'), 422);
        $data = $request->validate([
            'device_id' => 'required|integer|exists:device_registrations,id',
            'action' => 'required|in:mark,unmark',
            'test_label' => 'nullable|string|max:40',
        ]);
        $device = DeviceRegistration::findOrFail($data['device_id']);
        $mark = $data['action'] === 'mark';
        $device->update([
            'is_test_device' => $mark,
            'test_label' => $mark ? ($data['test_label'] ?? null) : null,
            'test_device_marked_at' => $mark ? now() : null,
        ]);
        $masked = substr($device->installation_id, 0, 8).'…';
        return back()->with('ok', ($mark ? 'تم تعليم جهاز التجربة ' : 'تم إلغاء تعليم الجهاز ').$masked)
            ->with('ok_en', ($mark ? 'Marked test device ' : 'Unmarked device ').$masked);
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\RegistrationRoster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RegistrationFormController extends Controller
{
    public function show(Request $request, string $type, int $id, RegistrationRoster $roster)
    {
        $activity = $roster->activity($type, $id);
        $canFill = $roster->canFill($activity, $request->user());
        abort_unless($canFill || $request->user()->is_admin, 403, '請先加入這個行程，再填寫報名資料。');

        return response()->view('registrations.form', [
            'activity' => $activity, 'title' => $roster->title($activity), 'type' => $type,
            'user' => $request->user(), 'canFill' => $canFill,
            'registration' => $activity->registrations()->where('user_id', $request->user()->id)->first(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, string $type, int $id, RegistrationRoster $roster)
    {
        $activity = $roster->activity($type, $id);
        abort_unless($roster->canFill($activity, $request->user()), 403);
        if (is_string($request->input('phone'))) {
            $phone = preg_replace('/[\s()-]+/', '', trim($request->input('phone')));
            $request->merge(['phone' => preg_replace('/^\+8860?/', '0', $phone)]);
        }
        $values = $request->validate([
            'phone' => ['required', 'string', 'regex:/^09[0-9]{8}$/', Rule::unique('users', 'phone')->ignore($request->user()->id)],
            'emergency_contact_name' => ['required', 'string', 'max:80'],
            'emergency_contact_phone' => ['required', 'string', 'max:30'],
            'dietary_restrictions' => ['nullable', 'string', 'max:500'],
            'health_notes' => ['nullable', 'string', 'max:500'],
            'special_requests' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'phone.regex' => '請填寫 09 開頭的 10 碼手機號碼，也可使用 +886 格式。',
            'phone.unique' => '這個手機號碼已被其他會員使用。',
            'required' => ':attribute 為必填欄位。',
            'max' => ':attribute 不可超過 :max 個字。',
        ], [
            'phone' => '手機', 'emergency_contact_name' => '緊急聯絡人', 'emergency_contact_phone' => '緊急聯絡電話',
            'dietary_restrictions' => '飲食需求', 'health_notes' => '健康備註', 'special_requests' => '特殊需求', 'notes' => '其他備註',
        ]);
        DB::transaction(function () use ($request, $activity, $values) {
            $request->user()->update(collect($values)->only(['phone', 'emergency_contact_name', 'emergency_contact_phone'])->all());
            $activity->registrations()->updateOrCreate(['user_id' => $request->user()->id],
                collect($values)->only(['dietary_restrictions', 'health_notes', 'special_requests', 'notes'])->all());
        });

        return redirect()->route('registrations.show', [$type, $id])->with('success', '報名資料已儲存，管理員現在可以查看。');
    }
}

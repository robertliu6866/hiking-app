<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExperienceApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExperienceApplicationController extends Controller
{
    public function index()
    {
        return view('admin.experience-applications.index', [
            'applications' => ExperienceApplication::with('user')
                ->orderByRaw("case when status = 'pending' then 0 else 1 end")
                ->latest()
                ->get(),
        ]);
    }

    public function approve(Request $request, ExperienceApplication $experienceApplication): RedirectResponse
    {
        abort_unless($experienceApplication->status === ExperienceApplication::STATUS_PENDING, 422);
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:1000']]);

        $level = $experienceApplication->requested_level === ExperienceApplication::LEVEL_TRIAL_ORGANIZER
            ? 'trial_organizer'
            : 'participant';

        $experienceApplication->user->update(['member_level' => $level]);
        $experienceApplication->update([
            'status' => ExperienceApplication::STATUS_APPROVED,
            'review_note' => $data['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', '資格申請已核准。');
    }

    public function reject(Request $request, ExperienceApplication $experienceApplication): RedirectResponse
    {
        abort_unless($experienceApplication->status === ExperienceApplication::STATUS_PENDING, 422);
        $data = $request->validate(['review_note' => ['required', 'string', 'max:1000']]);

        $experienceApplication->update([
            'status' => ExperienceApplication::STATUS_REJECTED,
            'review_note' => $data['review_note'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', '資格申請已標記為未核准。');
    }
}

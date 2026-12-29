<?php

namespace App\Livewire;

use App\Models\ExperienceApplication;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ExperienceApplicationForm extends Component
{
    public string $requested_level = ExperienceApplication::LEVEL_PARTICIPANT;

    public string $hiking_years = '';

    public ?int $activity_count = null;

    public ?int $longest_distance_km = null;

    public ?int $highest_elevation_gain_m = null;

    public string $experience_summary = '';

    public ?string $evidence_url = null;

    public function submit(): void
    {
        $this->validate([
            'requested_level' => ['required', Rule::in([
                ExperienceApplication::LEVEL_PARTICIPANT,
                ExperienceApplication::LEVEL_TRIAL_ORGANIZER,
            ])],
            'hiking_years' => ['required', 'string', 'max:50'],
            'activity_count' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'longest_distance_km' => ['nullable', 'integer', 'min:1', 'max:500'],
            'highest_elevation_gain_m' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'experience_summary' => ['required', 'string', 'min:30', 'max:2000'],
            'evidence_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $hasPendingApplication = auth()->user()->experienceApplications()
            ->where('status', ExperienceApplication::STATUS_PENDING)
            ->exists();

        if ($hasPendingApplication) {
            $this->addError('requested_level', '你已有一筆待審核的資格申請。');

            return;
        }

        auth()->user()->experienceApplications()->create([
            'requested_level' => $this->requested_level,
            'hiking_years' => $this->hiking_years,
            'activity_count' => $this->activity_count,
            'longest_distance_km' => $this->longest_distance_km,
            'highest_elevation_gain_m' => $this->highest_elevation_gain_m,
            'experience_summary' => $this->experience_summary,
            'evidence_url' => $this->evidence_url,
        ]);

        $this->reset(['hiking_years', 'activity_count', 'longest_distance_km', 'highest_elevation_gain_m', 'experience_summary', 'evidence_url']);
        session()->flash('experience_application_success', '申請已送出，我們會在審核後通知你。');
    }

    public function render()
    {
        return view('livewire.experience-application-form', [
            'latestApplication' => auth()->user()->experienceApplications()->latest()->first(),
        ]);
    }
}

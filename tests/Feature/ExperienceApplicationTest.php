<?php

namespace Tests\Feature;

use App\Livewire\ExperienceApplicationForm;
use App\Models\ExperienceApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExperienceApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_submit_an_experience_application(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ExperienceApplicationForm::class)
            ->set('requested_level', ExperienceApplication::LEVEL_TRIAL_ORGANIZER)
            ->set('hiking_years', '3 年')
            ->set('activity_count', 24)
            ->set('longest_distance_km', 22)
            ->set('highest_elevation_gain_m', 1800)
            ->set('experience_summary', '過去三年固定參與中級山與郊山活動，也曾協助朋友安排兩次單日行程與交通集合。')
            ->set('evidence_url', 'https://example.com/hiking-record')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('experience_applications', [
            'user_id' => $user->id,
            'requested_level' => ExperienceApplication::LEVEL_TRIAL_ORGANIZER,
            'status' => ExperienceApplication::STATUS_PENDING,
        ]);
    }

    public function test_admin_can_approve_trial_organizer_application(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $applicant = User::factory()->create();
        $application = ExperienceApplication::create([
            'user_id' => $applicant->id,
            'requested_level' => ExperienceApplication::LEVEL_TRIAL_ORGANIZER,
            'hiking_years' => '5 年',
            'experience_summary' => '有數次協助帶領單日郊山活動的經驗，熟悉行前確認、集合與折返時間管理。',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.experience-applications.approve', $application), ['review_note' => '資料完整'])
            ->assertRedirect();

        $this->assertSame('trial_organizer', $applicant->fresh()->member_level);
        $this->assertDatabaseHas('experience_applications', [
            'id' => $application->id,
            'status' => ExperienceApplication::STATUS_APPROVED,
            'reviewed_by' => $admin->id,
        ]);

        Livewire::actingAs($applicant)
            ->test(ExperienceApplicationForm::class)
            ->assertDontSee('經驗資格申請');
    }

    public function test_non_admin_cannot_review_applications(): void
    {
        $member = User::factory()->create();
        $application = ExperienceApplication::create([
            'user_id' => $member->id,
            'requested_level' => ExperienceApplication::LEVEL_PARTICIPANT,
            'hiking_years' => '2 年',
            'experience_summary' => '經常參與假日郊山活動，已有足夠經驗理解基本裝備與行前安全準備。',
        ]);

        $this->actingAs($member)
            ->patch(route('admin.experience-applications.approve', $application))
            ->assertForbidden();
    }
}

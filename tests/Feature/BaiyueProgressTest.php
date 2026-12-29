<?php

namespace Tests\Feature;

use App\Livewire\BaiyueProgressPanel;
use App\Models\BaiyueProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BaiyueProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_choose_a_hiking_path_without_changing_their_safety_level(): void
    {
        $user = User::factory()->create(['member_level' => 'participant']);

        Livewire::actingAs($user)
            ->test(BaiyueProgressPanel::class)
            ->call('choosePath', 'baiyue')
            ->assertHasNoErrors();

        $this->assertSame('baiyue', $user->fresh()->hiking_path);
        $this->assertSame('participant', $user->fresh()->member_level);
    }

    public function test_member_can_record_planned_and_completed_baiyue_peaks(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(BaiyueProgressPanel::class)
            ->set('peakName', '雪山')
            ->set('recordStatus', BaiyueProgress::STATUS_PLANNED)
            ->call('saveProgress')
            ->assertHasNoErrors()
            ->set('peakName', '玉山')
            ->set('recordStatus', BaiyueProgress::STATUS_COMPLETED)
            ->set('completedAt', now()->subDay()->toDateString())
            ->call('saveProgress')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('baiyue_progress', [
            'user_id' => $user->id,
            'peak_name' => '雪山',
            'status' => BaiyueProgress::STATUS_PLANNED,
        ]);
        $this->assertDatabaseHas('baiyue_progress', [
            'user_id' => $user->id,
            'peak_name' => '玉山',
            'status' => BaiyueProgress::STATUS_COMPLETED,
        ]);
    }
}

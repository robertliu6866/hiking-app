<?php

namespace Tests\Feature;

use App\Livewire\TripJoinControl;
use App\Livewire\WishJoinControl;
use App\Models\Trip;
use App\Models\TripWish;
use App\Models\User;
use App\Services\MemberProfileData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class RenderingPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_wish_card_database_work_does_not_grow_with_each_visible_avatar(): void
    {
        $viewer = User::factory()->create();
        $members = User::factory()->count(6)->create();
        $wish = TripWish::create(['user_id' => $viewer->id, 'mountain' => '效能測試', 'wished_date' => today()->addMonth()]);
        $this->actingAs($viewer);
        $small = $this->queriesFor($wish);
        $wish->allUsers()->attach($members->modelKeys(), ['status' => 'joined']);
        $large = $this->queriesFor($wish);
        $this->assertLessThanOrEqual($small + 1, $large, 'Avatar count must not cause per-member queries.');
        $this->assertLessThanOrEqual(6, $large);
    }

    public function test_batched_profile_statistics_are_current_and_following_is_viewer_specific(): void
    {
        $viewer = User::factory()->create();
        $member = User::factory()->create();
        $otherViewer = User::factory()->create();
        $trip = Trip::create(['user_id' => $member->id, 'title' => '統計測試', 'quota' => 5]);
        $trip->participants()->attach($member);
        $viewer->following()->attach($member);
        $this->actingAs($viewer);
        $data = app(MemberProfileData::class)->forUsers([$viewer, $member, $member]);
        $this->assertCount(2, $data);
        $this->assertSame(['joined' => 1, 'hosted' => 1, 'followers' => 1, 'is_self' => false, 'is_following' => true], $data[$member->id]);
        $this->assertTrue($data[$viewer->id]['is_self']);
        $this->assertFalse($data[$viewer->id]['is_following']);

        $this->actingAs($otherViewer);
        $this->assertFalse(app(MemberProfileData::class)->forUsers([$member])[$member->id]['is_following']);
        $viewer->following()->detach($member);
        $this->actingAs($viewer);
        $fresh = app(MemberProfileData::class)->forUsers([$member]);
        $this->assertFalse($fresh[$member->id]['is_following']);
        $this->assertSame(0, $fresh[$member->id]['followers']);

        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            $html = Blade::render('<x-member-profile-popover :user="$member" :profile="$profile" />', ['member' => $member, 'profile' => $fresh[$member->id]]);
            $this->assertCount(0, DB::getQueryLog(), 'Rendering prepared profile data must not query the database.');
            $this->assertStringContainsString('關注山友', $html);
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    public function test_search_summary_includes_all_pages_and_excludes_canceled_members(): void
    {
        $viewer = User::factory()->create();
        $canceled = User::factory()->create();
        foreach (range(1, 7) as $day) {
            $wish = TripWish::create(['user_id' => $viewer->id, 'mountain' => '效能測試', 'wished_date' => today()->addDays(10 + $day)]);
            $wish->allUsers()->attach([$viewer->id => ['status' => 'joined'], $canceled->id => ['status' => 'canceled']]);
        }
        $this->actingAs($viewer);
        $this->get(route('lotteries.yushan'))->assertOk()
            ->assertViewHas('totalMountains', 7)->assertViewHas('totalParticipants', 7)
            ->assertViewHas('nextWishDate', fn ($date) => $date->isSameDay(today()->addDays(11)))
            ->assertViewHas('wishes', fn ($wishes) => $wishes->count() === 5);
        $this->withHeader('X-Trip-Search', '1')->get(route('lotteries.yushan'))->assertOk()
            ->assertViewIs('lotteries.partials.results')->assertViewHas('totalParticipants', 7)
            ->assertViewMissing('mountainSuggestions')->assertViewMissing('availableMonths');
        $this->withHeader('X-Trip-Search', '1')->get(route('lotteries.yushan', ['q' => '不存在']))->assertOk()
            ->assertViewHas('totalParticipants', 0)->assertViewHas('totalMountains', 0)->assertViewHas('nextWishDate', null);
    }

    public function test_trip_details_and_dashboard_keep_member_counts_and_levels(): void
    {
        // The legacy trip screens are not exposed by the current wish-only routes.
        Route::post('/testing/trips/{trip}/join', fn () => response(''))->name('trips.join');
        Route::get('/testing/trips/{trip}', fn () => response(''))->name('trips.show');
        $viewer = User::factory()->create();
        $member = User::factory()->create(['name' => '經驗山友']);
        foreach (range(1, 3) as $index) {
            $trip = Trip::create(['user_id' => $member->id, 'title' => '活動'.$index, 'quota' => 8]);
        }
        $trip->participants()->attach([$member->id, $viewer->id]);
        $this->actingAs($viewer);
        Livewire::test(TripJoinControl::class, ['tripId' => $trip->id, 'variant' => 'detail'])
            ->assertSee('經驗山友')->assertSee('進階山友')->assertSee('主辦 3 次')->assertSee('參加 1 次');

        $wish = TripWish::create(['user_id' => $viewer->id, 'mountain' => '我的許願測試', 'wished_date' => today()->addMonth()]);
        $wish->allUsers()->attach([$viewer->id, $member->id], ['status' => 'joined']);
        $this->get(route('dashboard'))->assertOk()->assertSee('我的許願測試')->assertSee('經驗山友');
    }

    private function queriesFor(TripWish $wish): int
    {
        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            Livewire::test(WishJoinControl::class, ['wishId' => $wish->id])->assertSee('效能測試');

            return count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }
}

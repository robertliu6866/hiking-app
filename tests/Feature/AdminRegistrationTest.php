<?php

namespace Tests\Feature;

use App\Models\Trip;
use App\Models\TripRegistration;
use App\Models\TripWish;
use App\Models\User;
use App\Models\WishRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function wish(): TripWish
    {
        return TripWish::create(['user_id' => User::factory()->create()->id, 'mountain' => '玉山報名管理測試', 'wished_date' => now()->addMonth(), 'expected_participants' => 8]);
    }

    private function trip(): Trip
    {
        return Trip::create(['user_id' => User::factory()->create()->id, 'title' => '雪山活動', 'quota' => 8, 'price' => 1200, 'status' => 'open']);
    }

    private function member(array $values = []): User
    {
        return User::factory()->create($values + ['telephone' => '0223456789', 'address_city' => '臺北市', 'address_district' => '萬華區', 'address_line' => '測試路1號', 'nationality' => '中華民國', 'document_type' => 'national_id', 'identity_number' => 'A123456789', 'birth_date' => '1980-01-01', 'gender' => '男', 'phone' => fake()->unique()->numerify('09########'), 'emergency_contact_name' => '聯絡人', 'emergency_contact_phone' => '0987654321']);
    }

    public function test_admin_can_manage_both_activity_types_and_dashboard_has_no_missing_routes(): void
    {
        $wish = $this->wish();
        $trip = $this->trip();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.trips.index'))->assertOk()->assertSee($wish->mountain)->assertDontSee($trip->title);
        $this->get(route('admin.trips.index', ['type' => 'trip']))->assertOk()->assertSee($trip->title);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('許願揪團');
        $this->get(route('admin.trips.index', ['q' => '不存在']))->assertOk()->assertSee('目前沒有符合條件的行程');
    }

    public function test_roster_counts_joined_canceled_and_incomplete_members_separately(): void
    {
        $wish = $this->wish();
        $complete = $this->member(['name' => '資料完整團員']);
        $missing = $this->member(['name' => '缺資料團員', 'phone' => null]);
        $canceled = $this->member(['name' => '已取消團員']);
        $wish->allUsers()->attach([$complete->id => ['status' => 'joined'], $missing->id => ['status' => 'joined'], $canceled->id => ['status' => 'canceled']]);
        $wish->registrations()->create(['user_id' => $complete->id, 'health_notes' => '膝蓋需注意']);
        $wish->registrations()->create(['user_id' => $canceled->id]);
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.registrations.show', ['wish', $wish->id]))
            ->assertOk()->assertSee('膝蓋需注意')->assertSee('缺資料團員')->assertSee('已取消團員')
            ->assertViewHas('stats', ['joined' => 2, 'pending' => 0, 'complete' => 1, 'missing' => 1]);
        $this->get(route('admin.registrations.show', ['wish', $wish->id, 'completion' => 'missing', 'status' => 'joined']))
            ->assertOk()->assertSee('缺資料團員')->assertDontSee('資料完整團員')->assertDontSee('已取消團員');
    }

    public function test_trip_roster_uses_latest_order_and_does_not_count_expired_or_canceled_orders_as_pending(): void
    {
        $trip = $this->trip();
        $joined = $this->member();
        $pending = $this->member();
        $expired = $this->member();
        $canceled = $this->member();
        $trip->participants()->attach($joined);
        foreach ([[$pending, 'pending', now()->addHour()], [$expired, 'pending', now()->subHour()], [$canceled, 'pending', now()->addHour()], [$canceled, 'canceled', now()->addHour()]] as $index => [$member, $status, $expires]) {
            $trip->orders()->create(['user_id' => $member->id, 'merchant_order_id' => 'TEST-'.$index, 'amount' => 1200, 'status' => $status, 'expires_at' => $expires]);
        }
        $trip->registrations()->create(['user_id' => $joined->id]);
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.registrations.show', ['trip', $trip->id]))
            ->assertOk()->assertViewHas('stats', ['joined' => 1, 'pending' => 1, 'complete' => 1, 'missing' => 1])
            ->assertViewHas('rows', fn ($rows) => $rows->count() === 4 && $rows->where('status', 'expired')->count() === 1);
    }

    public function test_admin_pages_and_exports_are_not_accessible_to_members_or_guests(): void
    {
        $wish = $this->wish();
        foreach ([route('admin.trips.index'), route('admin.registrations.show', ['wish', $wish->id]), route('admin.registrations.export', ['wish', $wish->id])] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $this->actingAs($this->member());
        foreach ([route('admin.trips.index'), route('admin.registrations.show', ['wish', $wish->id]), route('admin.registrations.export', ['wish', $wish->id])] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_member_can_prefill_and_update_only_their_own_registration_without_changing_membership(): void
    {
        $wish = $this->wish();
        $member = $this->member();
        $other = $this->member();
        $wish->allUsers()->attach($member, ['status' => 'joined']);
        $wish->registrations()->create(['user_id' => $other->id, 'notes' => '他人的私密備註']);
        $this->actingAs($member)->get(route('registrations.show', ['wish', $wish->id]))
            ->assertOk()->assertSee($member->phone)->assertDontSee('他人的私密備註');
        $payload = ['user_id' => $other->id, 'phone' => '0900000000', 'emergency_contact_name' => '新的聯絡人', 'emergency_contact_phone' => '0911111111', 'dietary_restrictions' => '素食', 'health_notes' => '膝蓋注意'];
        $this->post(route('registrations.store', ['wish', $wish->id]), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('registrations.store', ['wish', $wish->id]), $payload + ['notes' => '再次更新'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('wish_registrations', ['trip_wish_id' => $wish->id, 'user_id' => $member->id, 'dietary_restrictions' => '素食']);
        $this->assertSame(2, WishRegistration::count());
        $this->assertSame('0900000000', $member->fresh()->phone);
        $this->assertSame('他人的私密備註', WishRegistration::where('user_id', $other->id)->first()->notes);
        $this->assertSame(1, $wish->users()->count());
    }

    public function test_nonparticipants_canceled_members_and_admin_preview_cannot_submit_forms(): void
    {
        $wish = $this->wish();
        $member = $this->member();
        $this->actingAs($member)->get(route('registrations.show', ['wish', $wish->id]))->assertForbidden();
        $wish->allUsers()->attach($member, ['status' => 'canceled']);
        $this->post(route('registrations.store', ['wish', $wish->id]), [])->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('registrations.show', ['wish', $wish->id]))->assertOk()->assertSee('管理員預覽模式');
        $this->post(route('registrations.store', ['wish', $wish->id]), [])->assertForbidden();
        $this->assertDatabaseCount('wish_registrations', 0);
    }

    public function test_form_validates_contact_fields_and_note_lengths(): void
    {
        $wish = $this->wish();
        $member = $this->member();
        $wish->allUsers()->attach($member, ['status' => 'joined']);
        $this->actingAs($member)->post(route('registrations.store', ['wish', $wish->id]), ['notes' => str_repeat('a', 501)])
            ->assertSessionHasErrors(['phone', 'emergency_contact_name', 'emergency_contact_phone', 'notes']);
        $this->assertDatabaseCount('wish_registrations', 0);
    }

    public function test_duplicate_phone_is_validated_and_international_mobile_is_normalized(): void
    {
        $wish = $this->wish();
        $member = $this->member();
        $other = $this->member();
        $wish->allUsers()->attach($member, ['status' => 'joined']);
        $this->actingAs($member)->post(route('registrations.store', ['wish', $wish->id]), [
            'phone' => $other->phone, 'emergency_contact_name' => '朋友', 'emergency_contact_phone' => '0212345678',
        ])->assertSessionHasErrors('phone');
        $this->post(route('registrations.store', ['wish', $wish->id]), [
            'phone' => '+886 900-000-001', 'emergency_contact_name' => '朋友', 'emergency_contact_phone' => '0212345678',
        ])->assertSessionHasNoErrors();
        $this->assertSame('0900000001', $member->fresh()->phone);
    }

    public function test_only_latest_unexpired_pending_order_allows_a_nonparticipant_to_fill(): void
    {
        $trip = $this->trip();
        $member = $this->member();
        $trip->orders()->create(['user_id' => $member->id, 'merchant_order_id' => 'PENDING', 'amount' => 1200, 'status' => 'pending', 'expires_at' => now()->addHour()]);
        $this->actingAs($member)->get(route('registrations.show', ['trip', $trip->id]))->assertOk();
        $trip->orders()->create(['user_id' => $member->id, 'merchant_order_id' => 'CANCELED', 'amount' => 1200, 'status' => 'canceled']);
        $this->get(route('registrations.show', ['trip', $trip->id]))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.trips.index', ['type' => 'trip']))->assertOk()
            ->assertViewHas('activities', fn ($activities) => $activities->first()->pending_count === 0);
    }

    public function test_existing_trip_forms_are_updated_without_creating_orders_or_changing_payment_state(): void
    {
        $trip = $this->trip();
        $member = $this->member();
        $trip->participants()->attach($member);
        $this->actingAs($member)->get(route('registrations.show', ['trip', $trip->id]))->assertOk();
        $this->post(route('registrations.store', ['trip', $trip->id]), ['phone' => $member->phone, 'emergency_contact_name' => '朋友', 'emergency_contact_phone' => '0912345678', 'notes' => '行程備註'])->assertSessionHasNoErrors();
        $this->assertSame('行程備註', TripRegistration::first()->notes);
        $this->assertDatabaseCount('trip_orders', 0);
        $this->assertSame(1, $trip->participants()->count());
    }

    public function test_csv_is_utf8_protects_formulas_and_contains_only_the_selected_activity(): void
    {
        $wish = $this->wish();
        $member = $this->member(['name' => '=SUM(1,1)']);
        $wish->allUsers()->attach($member, ['status' => 'joined']);
        $wish->registrations()->create(['user_id' => $member->id, 'notes' => "+危險公式\n換行,測試"]);
        $other = $this->wish();
        $other->allUsers()->attach($this->member(['name' => '其他行程團員']), ['status' => 'joined']);
        $response = $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.registrations.export', ['wish', $wish->id]))->assertOk()->assertDownload('registration-wish-'.$wish->id.'.csv');
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=SUM(1,1)", $csv);
        $this->assertStringContainsString("'+危險公式", $csv);
        $this->assertStringNotContainsString('其他行程團員', $csv);
    }
}

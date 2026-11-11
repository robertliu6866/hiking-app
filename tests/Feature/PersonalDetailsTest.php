<?php

namespace Tests\Feature;

use App\Livewire\MemberCenter;
use App\Livewire\ProfileEditForm;
use App\Models\TripWish;
use App\Models\User;
use App\Support\PersonalProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PersonalDetailsTest extends TestCase
{
    use RefreshDatabase;

    private function details(User $user): array
    {
        return ['name' => '隊員姓名', 'email' => $user->email, 'telephone' => '0223456789',
            'phone' => '+886 912-345-678', 'address_city' => '臺北市', 'address_district' => '萬華區',
            'address_line' => '測試路1號2樓', 'nationality' => '中華民國', 'document_type' => 'national_id',
            'identity_number' => 'a123456789', 'gender' => '男', 'birth_date' => '1980-01-01',
            'emergency_contact_name' => '未隨隊家人', 'emergency_contact_phone' => '0987654321'];
    }

    public function test_both_editors_save_standard_fields_and_encrypt_identity(): void
    {
        foreach ([MemberCenter::class, ProfileEditForm::class] as $component) {
            $user = User::factory()->create();
            $this->actingAs($user);
            $editor = Livewire::test($component, $component === ProfileEditForm::class ? ['user' => $user] : []);
            foreach ($this->details($user) as $field => $value) {
                $editor->set($field, $value);
            }
            $editor->call('save')->assertHasNoErrors();
            $saved = $user->fresh();
            $this->assertSame('0912345678', $saved->phone);
            $this->assertSame('臺北市萬華區測試路1號2樓', $saved->address);
            $this->assertSame($saved->birth_date->age, $saved->age);
            $this->assertSame('A123456789', $saved->identity_number);
            $this->assertNotSame('A123456789', DB::table('users')->where('id', $user->id)->value('identity_number'));
            $this->assertSame('A*****6789', $saved->masked_identity_number);
            $this->assertArrayNotHasKey('identity_number', $saved->toArray());
            $this->assertNotNull($saved->profile_completed_at);
            // Optional hiking fields are no longer required for completion.
            $this->assertTrue(PersonalProfile::complete($saved));
            $saved->update(['phone' => null]);
        }
    }

    public function test_required_fields_invalid_district_future_birthday_and_duplicate_phone_are_rejected(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create(['phone' => '0912345678']);
        $this->actingAs($user);
        $editor = Livewire::test(MemberCenter::class)->call('save')->assertHasErrors(['telephone', 'phone', 'address_city', 'identity_number', 'birth_date']);
        foreach ($this->details($user) as $field => $value) {
            $editor->set($field, $value);
        }
        $editor->set('address_district', '板橋區')->set('birth_date', today()->addDay()->toDateString())
            ->set('identity_number', 'INVALID')->call('save')->assertHasErrors(['address_district', 'birth_date', 'identity_number', 'phone']);
        $this->assertNull($user->fresh()->profile_completed_at);
        $this->assertSame('0912345678', $other->fresh()->phone);
    }

    public function test_city_change_clears_district_and_cancel_restores_saved_values(): void
    {
        $user = User::factory()->create(['address' => '台北市萬華區舊地址1號']);
        $this->actingAs($user);
        Livewire::test(MemberCenter::class)->assertSet('address_city', '臺北市')
            ->assertSet('address_district', '萬華區')->assertSet('address_line', '舊地址1號')
            ->call('toggleEdit')->set('address_city', '新北市')->assertSet('address_district', '')
            ->set('telephone', '0222222222')->call('toggleEdit')->assertSet('address_city', '臺北市')->assertSet('telephone', '');
        $this->assertSame('台北市萬華區舊地址1號', $user->fresh()->address);
    }

    public function test_passport_and_resident_permit_formats_can_be_saved(): void
    {
        foreach (['passport' => 'P12345678', 'resident_permit' => 'A812345678'] as $type => $number) {
            $user = User::factory()->create();
            $this->actingAs($user);
            $editor = Livewire::test(ProfileEditForm::class, ['user' => $user]);
            foreach ($this->details($user) as $field => $value) {
                $editor->set($field, $value);
            }
            $editor->set('nationality', '外國籍')->set('document_type', $type)->set('identity_number', $number)->call('save')->assertHasNoErrors();
            $this->assertSame($number, $user->fresh()->identity_number);
            $user->fresh()->update(['phone' => null]);
        }
    }

    public function test_other_members_cannot_edit_a_profile_and_read_only_page_masks_identity(): void
    {
        $owner = User::factory()->create(['identity_number' => 'A123456789']);
        $this->actingAs(User::factory()->create());
        Livewire::test(ProfileEditForm::class, ['user' => $owner])->assertForbidden();
        $this->actingAs($owner)->get(route('profile.show'))->assertOk()->assertSee('A*****6789')->assertDontSee('A123456789');
        $wish = TripWish::create(['user_id' => $owner->id, 'mountain' => '遮罩測試']);
        $wish->allUsers()->attach($owner, ['status' => 'joined']);
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.registrations.show', ['wish', $wish->id]))->assertOk()->assertSee('A*****6789')->assertDontSee('A123456789');
        $csv = $this->get(route('admin.registrations.export', ['wish', $wish->id]))->assertOk()->streamedContent();
        $this->assertStringContainsString('A*****6789', $csv);
        $this->assertStringNotContainsString('A123456789', $csv);
        $this->assertCount(22, config('taiwan-addresses'));
    }
}

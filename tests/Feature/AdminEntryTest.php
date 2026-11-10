<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_designated_existing_account_receives_admin_access_and_top_entry(): void
    {
        $user = User::factory()->create(['email' => 'o227786060@gmail.com', 'is_admin' => false]);
        $other = User::factory()->create(['is_admin' => false]);
        $mistyped = User::factory()->create(['email' => '0227786060@gmail.com', 'is_admin' => true]);
        $migration = require database_path('migrations/2026_11_10_000002_correct_designated_admin_email.php');
        $migration->up();
        $migration->up();

        $this->assertTrue($user->fresh()->is_admin);
        $this->assertFalse($mistyped->fresh()->is_admin);
        $this->assertFalse($other->fresh()->is_admin);
        $this->actingAs($user->fresh())->get(route('lotteries.yushan'))
            ->assertOk()->assertSee('管理後台')->assertSee(route('admin.trips.index'));
        $this->get(route('admin.trips.index'))->assertOk();
    }

    public function test_normal_members_do_not_see_the_admin_entry_or_gain_access(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get(route('lotteries.yushan'))->assertOk()->assertDontSee('管理後台');
        $this->get(route('admin.trips.index'))->assertForbidden();
    }

    public function test_missing_account_does_not_create_a_login_or_grant_other_members_access(): void
    {
        $other = User::factory()->create(['is_admin' => false]);
        $migration = require database_path('migrations/2026_11_10_000002_correct_designated_admin_email.php');
        $migration->up();

        $this->assertDatabaseMissing('users', ['email' => 'o227786060@gmail.com']);
        $this->assertFalse($other->fresh()->is_admin);
    }
}

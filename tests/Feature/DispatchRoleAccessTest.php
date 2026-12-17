<?php

namespace Tests\Feature;

use App\Models\DispatchLoad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DispatchRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-18 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dispatcher_is_limited_to_today_and_the_six_previous_days(): void
    {
        $recent = $this->makeLoad('RECENT-1', today()->subDays(6)->toDateString());
        $old = $this->makeLoad('OLD-1', today()->subDays(7)->toDateString());
        $dispatcher = User::create(['name' => 'Dispatcher', 'email' => 'dispatcher@test.local', 'password' => 'long-test-password', 'role' => 'dispatcher']);

        $this->actingAs($dispatcher)->get(route('dispatch.index'))
            ->assertOk()->assertSee('RECENT-1')->assertDontSee('OLD-1');
        $this->actingAs($dispatcher)->get(route('dispatch.loads.edit', $old))->assertNotFound();
    }

    public function test_admin_can_view_older_records_and_manage_staff(): void
    {
        $old = $this->makeLoad('HISTORY-1', today()->subYears(2)->toDateString());
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'long-test-password', 'role' => 'admin']);

        $this->actingAs($admin)->get(route('dispatch.index'))->assertOk()->assertSee('HISTORY-1');
        $this->get(route('dispatch.staff.index'))->assertOk();
    }

    public function test_today_view_shows_only_todays_loads_with_a_separate_daily_index(): void
    {
        $todayLoad = $this->makeLoad('TODAY-1', today()->toDateString());
        $yesterdayLoad = $this->makeLoad('YESTERDAY-1', today()->subDay()->toDateString());
        $admin = User::create(['name' => 'Admin', 'email' => 'today-admin@test.local', 'password' => 'long-test-password', 'role' => 'admin']);

        $this->actingAs($admin)->get(route('dispatch.today'))
            ->assertOk()
            ->assertSee("Today's Dispatch")
            ->assertSee('TODAY-1')
            ->assertDontSee('YESTERDAY-1')
            ->assertSee("Today's #");
    }

    public function test_today_view_keeps_blank_driver_loads_visible_as_return_loads(): void
    {
        $this->makeLoad('RETURN-100', today()->toDateString());
        $admin = User::create(['name' => 'Admin', 'email' => 'return-admin@test.local', 'password' => 'long-test-password', 'role' => 'admin']);

        $this->actingAs($admin)->get(route('dispatch.today'))
            ->assertOk()
            ->assertSee('RETURN-100')
            ->assertSee('UNASSIGNED / RETURN')
            ->assertSee('Unassigned / Return loads');
    }

    public function test_public_only_user_cannot_access_dispatch_portal(): void
    {
        $visitor = User::create(['name' => 'Public User', 'email' => 'visitor@test.local', 'password' => 'long-test-password', 'role' => 'user']);
        $this->actingAs($visitor)->get(route('dispatch.index'))->assertForbidden();
    }

    private function makeLoad(string $number, string $day): DispatchLoad
    {
        return DispatchLoad::create([
            'work_day' => $day,
            'company' => 'Test Freight Co.',
            'load_number' => $number,
            'status' => 'Pending',
            'pickup' => null,
            'delivery' => null,
        ]);
    }
}

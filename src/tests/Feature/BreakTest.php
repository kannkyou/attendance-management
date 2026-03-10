<?php

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BreakTest extends TestCase
{
    use RefreshDatabase;

    public function test_break_start_button_works_correctly(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 12, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 12, 0, 0));

        $user = $this->createVerifiedMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-10',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 10, 9, 0, 0),
            'clock_out_at' => null,
            'note' => null,
            'status' => 1,
        ]);

        $pageResponse = $this->actingAs($user, 'web')->get('/attendance');

        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('休憩入', false);

        $response = $this->actingAs($user, 'web')->post('/attendance/break-start');

        $response->assertRedirect('/attendance');

        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'work_date' => '2026-03-10',
            'status' => 2,
        ]);

        $attendancePage = $this->actingAs($user, 'web')->get('/attendance');

        $attendancePage->assertStatus(200);
        $attendancePage->assertSee('休憩中', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_break_can_be_taken_multiple_times_in_one_day(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 12, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 12, 0, 0));

        $user = $this->createVerifiedMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-10',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 10, 9, 0, 0),
            'clock_out_at' => null,
            'note' => null,
            'status' => 1,
        ]);

        $this->actingAs($user, 'web')->post('/attendance/break-start');

        Carbon::setTestNow(Carbon::create(2026, 3, 10, 12, 30, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 12, 30, 0));

        $this->actingAs($user, 'web')->post('/attendance/break-end');

        $response = $this->actingAs($user, 'web')->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('休憩入', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_break_end_button_works_correctly(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 12, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 12, 0, 0));

        $user = $this->createVerifiedMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-10',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 10, 9, 0, 0),
            'clock_out_at' => null,
            'note' => null,
            'status' => 1,
        ]);

        $this->actingAs($user, 'web')->post('/attendance/break-start');

        $breakPage = $this->actingAs($user, 'web')->get('/attendance');
        $breakPage->assertSee('休憩戻', false);

        Carbon::setTestNow(Carbon::create(2026, 3, 10, 12, 30, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 12, 30, 0));

        $response = $this->actingAs($user, 'web')->post('/attendance/break-end');

        $response->assertRedirect('/attendance');

        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'work_date' => '2026-03-10',
            'status' => 1,
        ]);

        $attendancePage = $this->actingAs($user, 'web')->get('/attendance');

        $attendancePage->assertStatus(200);
        $attendancePage->assertSee('出勤中', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_break_end_can_be_done_multiple_times_in_one_day(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 12, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 12, 0, 0));

        $user = $this->createVerifiedMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-10',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 10, 9, 0, 0),
            'clock_out_at' => null,
            'note' => null,
            'status' => 1,
        ]);

        $this->actingAs($user, 'web')->post('/attendance/break-start');

        Carbon::setTestNow(Carbon::create(2026, 3, 10, 12, 30, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 12, 30, 0));

        $this->actingAs($user, 'web')->post('/attendance/break-end');

        Carbon::setTestNow(Carbon::create(2026, 3, 10, 15, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 15, 0, 0));

        $this->actingAs($user, 'web')->post('/attendance/break-start');

        $response = $this->actingAs($user, 'web')->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('休憩戻', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_break_time_is_displayed_on_attendance_list(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 9, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 9, 0, 0));

        $user = $this->createVerifiedMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-10',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 10, 9, 0, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 3, 10, 18, 0, 0),
            'note' => null,
            'status' => 1,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 3, 10, 12, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 12, 0, 0));

        $this->actingAs($user, 'web')->post('/attendance/break-start');

        Carbon::setTestNow(Carbon::create(2026, 3, 10, 12, 30, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 12, 30, 0));

        $this->actingAs($user, 'web')->post('/attendance/break-end');

        $listResponse = $this->actingAs($user, 'web')->get('/attendance/list?month=2026-03');

        $listResponse->assertStatus(200);
        $listResponse->assertSee('03/10(火)', false);
        $listResponse->assertSee('00:30', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    private function createVerifiedMember(): User
    {
        $user = User::create([
            'name' => '山田太郎',
            'email' => 'test' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'member',
        ]);

        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }
}
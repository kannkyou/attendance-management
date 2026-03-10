<?php

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClockInTest extends TestCase
{
    use RefreshDatabase;

    public function test_clock_in_button_works_correctly(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 9, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 9, 0, 0));

        $user = $this->createVerifiedMember();

        $pageResponse = $this->actingAs($user, 'web')->get('/attendance');

        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('出勤', false);

        $response = $this->actingAs($user, 'web')->post('/attendance/clock-in');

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

    public function test_clock_in_button_is_not_displayed_after_user_has_finished_work(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 18, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 18, 0, 0));

        $user = $this->createVerifiedMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => CarbonImmutable::today()->toDateString(),
            'clock_in_at' => CarbonImmutable::today()->setTime(9, 0),
            'clock_out_at' => CarbonImmutable::today()->setTime(18, 0),
            'note' => null,
            'status' => 3,
        ]);

        $response = $this->actingAs($user, 'web')->get('/attendance');

        $response->assertStatus(200);
        $response->assertDontSee('出勤', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_clock_in_time_is_displayed_on_attendance_list(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 9, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 9, 0, 0));

        $user = $this->createVerifiedMember();

        $response = $this->actingAs($user, 'web')->post('/attendance/clock-in');

        $response->assertRedirect('/attendance');

        $listResponse = $this->actingAs($user, 'web')->get('/attendance/list?month=2026-03');

        $listResponse->assertStatus(200);
        $listResponse->assertSee('03/10(火)', false);
        $listResponse->assertSee('09:00', false);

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
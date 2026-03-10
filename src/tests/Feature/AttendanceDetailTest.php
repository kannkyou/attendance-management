<?php

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_name_on_attendance_detail_page_is_logged_in_users_name(): void
    {
        $user = $this->createVerifiedMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-03',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 3, 9, 0, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 3, 3, 18, 0, 0),
            'note' => '通常勤務',
            'status' => 3,
        ]);

        $response = $this->actingAs($user, 'web')->get('/attendance/detail/2026-03-03');

        $response->assertStatus(200);
        $response->assertSee('名前', false);
        $response->assertSee('山田太郎', false);
    }

    public function test_date_on_attendance_detail_page_is_selected_date(): void
    {
        $user = $this->createVerifiedMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-03',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 3, 9, 0, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 3, 3, 18, 0, 0),
            'note' => '通常勤務',
            'status' => 3,
        ]);

        $response = $this->actingAs($user, 'web')->get('/attendance/detail/2026-03-03');

        $response->assertStatus(200);
        $response->assertSee('日付', false);
        $response->assertSee('2026年', false);
        $response->assertSee('3月3日', false);
    }

    public function test_clock_in_and_clock_out_time_match_logged_in_users_attendance(): void
    {
        $user = $this->createVerifiedMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-03',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 3, 9, 0, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 3, 3, 18, 0, 0),
            'note' => '通常勤務',
            'status' => 3,
        ]);

        $response = $this->actingAs($user, 'web')->get('/attendance/detail/2026-03-03');

        $response->assertStatus(200);
        $response->assertSee('出勤・退勤', false);
        $response->assertSee('09:00', false);
        $response->assertSee('18:00', false);
    }

    public function test_break_time_matches_logged_in_users_attendance(): void
    {
        $user = $this->createVerifiedMember();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-03',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 3, 9, 0, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 3, 3, 18, 0, 0),
            'note' => '通常勤務',
            'status' => 3,
        ]);

        BreakTime::create([
            'attendance_id' => $attendance->id,
            'break_start_at' => CarbonImmutable::create(2026, 3, 3, 12, 0, 0),
            'break_end_at' => CarbonImmutable::create(2026, 3, 3, 13, 0, 0),
        ]);

        $response = $this->actingAs($user, 'web')->get('/attendance/detail/2026-03-03');

        $response->assertStatus(200);
        $response->assertSee('休憩', false);
        $response->assertSee('12:00', false);
        $response->assertSee('13:00', false);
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
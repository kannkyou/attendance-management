<?php

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttendanceListTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_of_users_attendance_information_is_displayed(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 9, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 9, 0, 0));

        $user = $this->createVerifiedMember('member1@example.com');
        $otherUser = $this->createVerifiedMember('member2@example.com');

        $attendance1 = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-03',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 3, 9, 0, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 3, 3, 18, 0, 0),
            'note' => null,
            'status' => 3,
        ]);

        BreakTime::create([
            'attendance_id' => $attendance1->id,
            'break_start_at' => CarbonImmutable::create(2026, 3, 3, 12, 0, 0),
            'break_end_at' => CarbonImmutable::create(2026, 3, 3, 13, 0, 0),
        ]);

        $attendance2 = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-04',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 4, 9, 30, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 3, 4, 18, 30, 0),
            'note' => null,
            'status' => 3,
        ]);

        BreakTime::create([
            'attendance_id' => $attendance2->id,
            'break_start_at' => CarbonImmutable::create(2026, 3, 4, 12, 15, 0),
            'break_end_at' => CarbonImmutable::create(2026, 3, 4, 13, 0, 0),
        ]);

        Attendance::create([
            'user_id' => $otherUser->id,
            'work_date' => '2026-03-05',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 5, 8, 0, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 3, 5, 17, 0, 0),
            'note' => null,
            'status' => 3,
        ]);

        $response = $this->actingAs($user, 'web')->get('/attendance/list?month=2026-03');

        $response->assertStatus(200);

        $response->assertSee('03/03(火)', false);
        $response->assertSee('09:00', false);
        $response->assertSee('18:00', false);
        $response->assertSee('01:00', false);
        $response->assertSee('08:00', false);

        $response->assertSee('03/04(水)', false);
        $response->assertSee('09:30', false);
        $response->assertSee('18:30', false);
        $response->assertSee('00:45', false);
        $response->assertSee('08:15', false);

        $response->assertDontSee('17:00', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_current_month_is_displayed_when_attendance_list_page_is_opened(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 9, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 9, 0, 0));

        $user = $this->createVerifiedMember();

        $response = $this->actingAs($user, 'web')->get('/attendance/list');

        $response->assertStatus(200);
        $response->assertSee('2026/03', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_previous_month_information_is_displayed_when_previous_month_button_is_pressed(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 9, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 9, 0, 0));

        $user = $this->createVerifiedMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-02-20',
            'clock_in_at' => CarbonImmutable::create(2026, 2, 20, 9, 0, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 2, 20, 18, 0, 0),
            'note' => null,
            'status' => 3,
        ]);

        $response = $this->actingAs($user, 'web')->get('/attendance/list?month=2026-02');

        $response->assertStatus(200);
        $response->assertSee('2026/02', false);
        $response->assertSee('02/20(金)', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_next_month_information_is_displayed_when_next_month_button_is_pressed(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 9, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 9, 0, 0));

        $user = $this->createVerifiedMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-04-10',
            'clock_in_at' => CarbonImmutable::create(2026, 4, 10, 9, 0, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 4, 10, 18, 0, 0),
            'note' => null,
            'status' => 3,
        ]);

        $response = $this->actingAs($user, 'web')->get('/attendance/list?month=2026-04');

        $response->assertStatus(200);
        $response->assertSee('2026/04', false);
        $response->assertSee('04/10(金)', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_user_can_navigate_to_attendance_detail_page_from_list(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 9, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 9, 0, 0));

        $user = $this->createVerifiedMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-03',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 3, 9, 0, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 3, 3, 18, 0, 0),
            'note' => '通常勤務',
            'status' => 3,
        ]);

        $response = $this->actingAs($user, 'web')->get('/attendance/list?month=2026-03');

        $response->assertStatus(200);
        $response->assertSee('/attendance/detail/2026-03-03', false);

        $detailResponse = $this->actingAs($user, 'web')->get('/attendance/detail/2026-03-03');

        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('勤怠詳細', false);
        $detailResponse->assertSee('2026年', false);
        $detailResponse->assertSee('3月3日', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    private function createVerifiedMember(string $email = null): User
    {
        $user = User::create([
            'name' => '山田太郎',
            'email' => $email ?? 'test' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'member',
        ]);

        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }
}
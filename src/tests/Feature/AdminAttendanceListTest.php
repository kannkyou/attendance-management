<?php

namespace Tests\Feature\Admin;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAttendanceListTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_all_users_attendance_for_the_day(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 9, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 9, 0, 0));

        $admin = $this->createVerifiedAdmin();

        $member1 = $this->createVerifiedMember('member1@example.com', '山田太郎');
        $member2 = $this->createVerifiedMember('member2@example.com', '佐藤花子');
        $member3 = $this->createVerifiedMember('member3@example.com', '鈴木一郎');

        $attendance1 = Attendance::create([
            'user_id' => $member1->id,
            'work_date' => '2026-03-10',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 10, 9, 0, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 3, 10, 18, 0, 0),
            'note' => null,
            'status' => 3,
        ]);

        BreakTime::create([
            'attendance_id' => $attendance1->id,
            'break_start_at' => CarbonImmutable::create(2026, 3, 10, 12, 0, 0),
            'break_end_at' => CarbonImmutable::create(2026, 3, 10, 13, 0, 0),
        ]);

        $attendance2 = Attendance::create([
            'user_id' => $member2->id,
            'work_date' => '2026-03-10',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 10, 8, 30, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 3, 10, 17, 30, 0),
            'note' => null,
            'status' => 3,
        ]);

        BreakTime::create([
            'attendance_id' => $attendance2->id,
            'break_start_at' => CarbonImmutable::create(2026, 3, 10, 12, 15, 0),
            'break_end_at' => CarbonImmutable::create(2026, 3, 10, 13, 0, 0),
        ]);

        $response = $this->actingAs($admin, 'web')->get('/admin/attendance/list');

        $response->assertStatus(200);

        $response->assertSee('山田太郎', false);
        $response->assertSee('09:00', false);
        $response->assertSee('18:00', false);
        $response->assertSee('01:00', false);
        $response->assertSee('08:00', false);

        $response->assertSee('佐藤花子', false);
        $response->assertSee('08:30', false);
        $response->assertSee('17:30', false);
        $response->assertSee('00:45', false);
        $response->assertSee('08:15', false);

        $response->assertSee('鈴木一郎', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_current_date_is_displayed_when_admin_attendance_list_is_opened(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 9, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 9, 0, 0));

        $admin = $this->createVerifiedAdmin();

        $response = $this->actingAs($admin, 'web')->get('/admin/attendance/list');

        $response->assertStatus(200);
        $response->assertSee('2026年3月10日', false);
        $response->assertSee('2026/03/10', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_previous_day_attendance_is_displayed_when_previous_day_is_selected(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 9, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 9, 0, 0));

        $admin = $this->createVerifiedAdmin();
        $member = $this->createVerifiedMember('member1@example.com', '山田太郎');

        $attendance = Attendance::create([
            'user_id' => $member->id,
            'work_date' => '2026-03-09',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 9, 9, 0, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 3, 9, 18, 0, 0),
            'note' => null,
            'status' => 3,
        ]);

        BreakTime::create([
            'attendance_id' => $attendance->id,
            'break_start_at' => CarbonImmutable::create(2026, 3, 9, 12, 0, 0),
            'break_end_at' => CarbonImmutable::create(2026, 3, 9, 13, 0, 0),
        ]);

        $response = $this->actingAs($admin, 'web')->get('/admin/attendance/list?date=2026-03-09');

        $response->assertStatus(200);
        $response->assertSee('2026年3月9日', false);
        $response->assertSee('2026/03/09', false);
        $response->assertSee('山田太郎', false);
        $response->assertSee('09:00', false);
        $response->assertSee('18:00', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_next_day_attendance_is_displayed_when_next_day_is_selected(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 9, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 9, 0, 0));

        $admin = $this->createVerifiedAdmin();
        $member = $this->createVerifiedMember('member1@example.com', '山田太郎');

        $attendance = Attendance::create([
            'user_id' => $member->id,
            'work_date' => '2026-03-11',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 11, 9, 0, 0),
            'clock_out_at' => CarbonImmutable::create(2026, 3, 11, 18, 0, 0),
            'note' => null,
            'status' => 3,
        ]);

        BreakTime::create([
            'attendance_id' => $attendance->id,
            'break_start_at' => CarbonImmutable::create(2026, 3, 11, 12, 0, 0),
            'break_end_at' => CarbonImmutable::create(2026, 3, 11, 13, 0, 0),
        ]);

        $response = $this->actingAs($admin, 'web')->get('/admin/attendance/list?date=2026-03-11');

        $response->assertStatus(200);
        $response->assertSee('2026年3月11日', false);
        $response->assertSee('2026/03/11', false);
        $response->assertSee('山田太郎', false);
        $response->assertSee('09:00', false);
        $response->assertSee('18:00', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    private function createVerifiedAdmin(?string $email = null): User
    {
        $user = User::create([
            'name' => '管理者',
            'email' => $email ?? 'admin' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }

    private function createVerifiedMember(?string $email = null, string $name = '山田太郎'): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email ?? 'member' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'member',
        ]);

        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }
}
<?php

namespace Tests\Feature\Admin;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_selected_attendance_data_is_displayed_on_admin_detail_page(): void
    {
        $admin = $this->createVerifiedAdmin();
        $member = $this->createVerifiedMember('member1@example.com', '山田太郎');

        $attendance = Attendance::create([
            'user_id' => $member->id,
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

        $response = $this->actingAs($admin, 'web')
            ->get('/admin/attendance/2026-03-03?user_id=' . $member->id);

        $response->assertStatus(200);
        $response->assertSee('勤怠詳細', false);
        $response->assertSee('山田太郎', false);
        $response->assertSee('2026年', false);
        $response->assertSee('3月3日', false);
        $response->assertSee('09:00', false);
        $response->assertSee('18:00', false);
        $response->assertSee('12:00', false);
        $response->assertSee('13:00', false);
        $response->assertSee('通常勤務', false);
    }

    public function test_validation_error_is_displayed_when_clock_in_is_later_than_clock_out(): void
    {
        $admin = $this->createVerifiedAdmin();
        $member = $this->createVerifiedMember('member1@example.com', '山田太郎');

        $this->createAttendanceWithBreak($member, '2026-03-03');

        $response = $this->actingAs($admin, 'web')
            ->from('/admin/attendance/2026-03-03?user_id=' . $member->id)
            ->post('/admin/attendance/2026-03-03', [
                'user_id' => $member->id,
                'clock_in_at' => '19:00',
                'clock_out_at' => '18:00',
                'break1_start_at' => '12:00',
                'break1_end_at' => '13:00',
                'break2_start_at' => '',
                'break2_end_at' => '',
                'note' => '管理者修正',
            ]);

        $response->assertRedirect('/admin/attendance/2026-03-03?user_id=' . $member->id);
        $response->assertSessionHasErrors([
            'clock_in_at' => '出勤時間もしくは退勤時間が不適切な値です',
        ]);
    }

    public function test_validation_error_is_displayed_when_break_start_is_later_than_clock_out(): void
    {
        $admin = $this->createVerifiedAdmin();
        $member = $this->createVerifiedMember('member1@example.com', '山田太郎');

        $this->createAttendanceWithBreak($member, '2026-03-03');

        $response = $this->actingAs($admin, 'web')
            ->from('/admin/attendance/2026-03-03?user_id=' . $member->id)
            ->post('/admin/attendance/2026-03-03', [
                'user_id' => $member->id,
                'clock_in_at' => '09:00',
                'clock_out_at' => '18:00',
                'break1_start_at' => '18:30',
                'break1_end_at' => '19:00',
                'break2_start_at' => '',
                'break2_end_at' => '',
                'note' => '管理者修正',
            ]);

        $response->assertRedirect('/admin/attendance/2026-03-03?user_id=' . $member->id);
        $response->assertSessionHasErrors([
            'break1_start_at' => '休憩時間が不適切な値です',
        ]);
    }

    public function test_validation_error_is_displayed_when_break_end_is_later_than_clock_out(): void
    {
        $admin = $this->createVerifiedAdmin();
        $member = $this->createVerifiedMember('member1@example.com', '山田太郎');

        $this->createAttendanceWithBreak($member, '2026-03-03');

        $response = $this->actingAs($admin, 'web')
            ->from('/admin/attendance/2026-03-03?user_id=' . $member->id)
            ->post('/admin/attendance/2026-03-03', [
                'user_id' => $member->id,
                'clock_in_at' => '09:00',
                'clock_out_at' => '18:00',
                'break1_start_at' => '17:30',
                'break1_end_at' => '18:30',
                'break2_start_at' => '',
                'break2_end_at' => '',
                'note' => '管理者修正',
            ]);

        $response->assertRedirect('/admin/attendance/2026-03-03?user_id=' . $member->id);
        $response->assertSessionHasErrors([
            'break1_end_at' => '休憩時間もしくは退勤時間が不適切な値です',
        ]);
    }

    public function test_validation_error_is_displayed_when_note_is_empty(): void
    {
        $admin = $this->createVerifiedAdmin();
        $member = $this->createVerifiedMember('member1@example.com', '山田太郎');

        $this->createAttendanceWithBreak($member, '2026-03-03');

        $response = $this->actingAs($admin, 'web')
            ->from('/admin/attendance/2026-03-03?user_id=' . $member->id)
            ->post('/admin/attendance/2026-03-03', [
                'user_id' => $member->id,
                'clock_in_at' => '09:00',
                'clock_out_at' => '18:00',
                'break1_start_at' => '12:00',
                'break1_end_at' => '13:00',
                'break2_start_at' => '',
                'break2_end_at' => '',
                'note' => '',
            ]);

        $response->assertRedirect('/admin/attendance/2026-03-03?user_id=' . $member->id);
        $response->assertSessionHasErrors([
            'note' => '備考を記入してください',
        ]);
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

    private function createAttendanceWithBreak(User $user, string $date): Attendance
    {
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => $date,
            'clock_in_at' => CarbonImmutable::parse($date . ' 09:00:00'),
            'clock_out_at' => CarbonImmutable::parse($date . ' 18:00:00'),
            'note' => '通常勤務',
            'status' => 3,
        ]);

        BreakTime::create([
            'attendance_id' => $attendance->id,
            'break_start_at' => CarbonImmutable::parse($date . ' 12:00:00'),
            'break_end_at' => CarbonImmutable::parse($date . ' 13:00:00'),
        ]);

        return $attendance;
    }
}
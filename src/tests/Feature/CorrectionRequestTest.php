<?php

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\CorrectionRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttendanceCorrectionRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_error_is_displayed_when_clock_in_is_later_than_clock_out(): void
    {
        $user = $this->createVerifiedMember();
        $this->createAttendanceWithBreak($user, '2026-03-03');

        $response = $this->actingAs($user, 'web')
            ->from('/attendance/detail/2026-03-03')
            ->post('/attendance/detail/2026-03-03', [
                'clock_in_at' => '19:00',
                'clock_out_at' => '18:00',
                'break1_start_at' => '12:00',
                'break1_end_at' => '13:00',
                'break2_start_at' => '',
                'break2_end_at' => '',
                'note' => '電車遅延のため修正',
            ]);

        $response->assertRedirect('/attendance/detail/2026-03-03');
        $response->assertSessionHasErrors([
            'clock_in_at' => '出勤時間もしくは退勤時間が不適切な値です',
        ]);
    }

    public function test_validation_error_is_displayed_when_break_start_is_later_than_clock_out(): void
    {
        $user = $this->createVerifiedMember();
        $this->createAttendanceWithBreak($user, '2026-03-03');

        $response = $this->actingAs($user, 'web')
            ->from('/attendance/detail/2026-03-03')
            ->post('/attendance/detail/2026-03-03', [
                'clock_in_at' => '09:00',
                'clock_out_at' => '18:00',
                'break1_start_at' => '18:30',
                'break1_end_at' => '19:00',
                'break2_start_at' => '',
                'break2_end_at' => '',
                'note' => '休憩時間修正',
            ]);

        $response->assertRedirect('/attendance/detail/2026-03-03');
        $response->assertSessionHasErrors([
            'break1_start_at' => '休憩時間が不適切な値です',
        ]);
    }

    public function test_validation_error_is_displayed_when_break_end_is_later_than_clock_out(): void
    {
        $user = $this->createVerifiedMember();
        $this->createAttendanceWithBreak($user, '2026-03-03');

        $response = $this->actingAs($user, 'web')
            ->from('/attendance/detail/2026-03-03')
            ->post('/attendance/detail/2026-03-03', [
                'clock_in_at' => '09:00',
                'clock_out_at' => '18:00',
                'break1_start_at' => '17:30',
                'break1_end_at' => '18:30',
                'break2_start_at' => '',
                'break2_end_at' => '',
                'note' => '休憩終了修正',
            ]);

        $response->assertRedirect('/attendance/detail/2026-03-03');
        $response->assertSessionHasErrors([
            'break1_end_at' => '休憩時間もしくは退勤時間が不適切な値です',
        ]);
    }

    public function test_validation_error_is_displayed_when_note_is_empty(): void
    {
        $user = $this->createVerifiedMember();
        $this->createAttendanceWithBreak($user, '2026-03-03');

        $response = $this->actingAs($user, 'web')
            ->from('/attendance/detail/2026-03-03')
            ->post('/attendance/detail/2026-03-03', [
                'clock_in_at' => '09:00',
                'clock_out_at' => '18:00',
                'break1_start_at' => '12:00',
                'break1_end_at' => '13:00',
                'break2_start_at' => '',
                'break2_end_at' => '',
                'note' => '',
            ]);

        $response->assertRedirect('/attendance/detail/2026-03-03');
        $response->assertSessionHasErrors([
            'note' => '備考を記入してください',
        ]);
    }

    public function test_correction_request_is_created_and_displayed_on_admin_pages(): void
    {
        $user = $this->createVerifiedMember('member1@example.com');
        $admin = $this->createVerifiedAdmin('admin@example.com');

        $attendance = $this->createAttendanceWithBreak($user, '2026-03-03');

        $response = $this->actingAs($user, 'web')
            ->post('/attendance/detail/2026-03-03', [
                'clock_in_at' => '08:45',
                'clock_out_at' => '18:10',
                'break1_start_at' => '12:00',
                'break1_end_at' => '13:00',
                'break2_start_at' => '',
                'break2_end_at' => '',
                'note' => '打刻漏れのため修正申請',
            ]);

        $response->assertRedirect('/attendance/detail/2026-03-03');

        $this->assertDatabaseHas('correction_requests', [
            'attendance_id' => $attendance->id,
            'request_user' => $user->id,
            'status' => 0,
            'reason' => '打刻漏れのため修正申請',
        ]);

        $requestRecord = CorrectionRequest::where('attendance_id', $attendance->id)->first();
        $this->assertNotNull($requestRecord);

        $adminListResponse = $this->actingAs($admin, 'web')
            ->get('/admin/correction_request/list?tab=waiting');

        $adminListResponse->assertStatus(200);
        $adminListResponse->assertSee('山田太郎', false);
        $adminListResponse->assertSee('打刻漏れのため修正申請', false);

        $adminShowResponse = $this->actingAs($admin, 'web')
            ->get('/admin/correction_request/' . $requestRecord->id);

        $adminShowResponse->assertStatus(200);
        $adminShowResponse->assertSee('08:45', false);
        $adminShowResponse->assertSee('18:10', false);
    }

    public function test_all_pending_requests_by_logged_in_user_are_displayed_on_request_list(): void
    {
        $user = $this->createVerifiedMember('member1@example.com');

        $attendance1 = $this->createAttendanceWithBreak($user, '2026-03-03');
        $attendance2 = $this->createAttendanceWithBreak($user, '2026-03-04');

        $this->createPendingCorrectionRequest($attendance1, $user, '申請理由1', '08:50');
        $this->createPendingCorrectionRequest($attendance2, $user, '申請理由2', '08:40');

        $response = $this->actingAs($user, 'web')
            ->get('/correction_request/list?tab=waiting');

        $response->assertStatus(200);
        $response->assertSee('申請理由1', false);
        $response->assertSee('申請理由2', false);
        $response->assertSee('承認待ち', false);
    }

    public function test_all_approved_requests_are_displayed_on_approved_tab(): void
    {
        $user = $this->createVerifiedMember('member1@example.com');
        $admin = $this->createVerifiedAdmin('admin@example.com');

        $attendance = $this->createAttendanceWithBreak($user, '2026-03-03');

        $requestRecord = $this->createPendingCorrectionRequest($attendance, $user, '承認待ち申請', '08:50');

        $this->actingAs($admin, 'web')
            ->post('/admin/correction_request/' . $requestRecord->id . '/approve')
            ->assertRedirect('/admin/correction_request/' . $requestRecord->id);

        $response = $this->actingAs($user, 'web')
            ->get('/correction_request/list?tab=approved');

        $response->assertStatus(200);
        $response->assertSee('承認済み', false);
        $response->assertSee('承認待ち申請', false);
    }

    public function test_user_can_navigate_to_attendance_detail_from_request_list(): void
    {
        $user = $this->createVerifiedMember('member1@example.com');

        $attendance = $this->createAttendanceWithBreak($user, '2026-03-03');
        $this->createPendingCorrectionRequest($attendance, $user, '詳細確認用申請', '08:50');

        $listResponse = $this->actingAs($user, 'web')
            ->get('/correction_request/list?tab=waiting');

        $listResponse->assertStatus(200);
        $listResponse->assertSee('/attendance/detail/2026-03-03', false);

        $detailResponse = $this->actingAs($user, 'web')
            ->get('/attendance/detail/2026-03-03');

        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('勤怠詳細', false);
    }

    private function createVerifiedMember(string $email = null): User
    {
        $user = User::create([
            'name' => '山田太郎',
            'email' => $email ?? 'member' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'member',
        ]);

        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }

    private function createVerifiedAdmin(string $email = null): User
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

    private function createPendingCorrectionRequest(
        Attendance $attendance,
        User $user,
        string $reason,
        string $clockInAfter
    ): CorrectionRequest {
        $requestRecord = CorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'request_user' => $user->id,
            'status' => 0,
            'reason' => $reason,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        $requestRecord->items()->create([
            'change_type' => 'clock_in_at',
            'before_value' => '09:00',
            'after_value' => $clockInAfter,
        ]);

        $requestRecord->items()->create([
            'change_type' => 'note',
            'before_value' => '通常勤務',
            'after_value' => $reason,
        ]);

        return $requestRecord;
    }
}
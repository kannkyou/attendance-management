<?php

namespace Tests\Feature\Admin;

use Tests\TestCase;
use App\Models\User;
use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Models\CorrectionRequestItem;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class AdminCorrectionRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_all_pending_requests(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createMember();

        $attendance = $this->createAttendance($user);

        CorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'request_user' => $user->id,
            'status' => 0,
            'reason' => '修正申請テスト',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/correction_request/list?tab=waiting');

        $response->assertStatus(200);
        $response->assertSee('修正申請テスト', false);
    }

    public function test_admin_can_see_all_approved_requests(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createMember();

        $attendance = $this->createAttendance($user);

        CorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'request_user' => $user->id,
            'status' => 1,
            'reason' => '承認済みテスト',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/correction_request/list?tab=approved');

        $response->assertStatus(200);
        $response->assertSee('承認済みテスト', false);
    }

    public function test_admin_can_see_correction_request_detail(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createMember();

        $attendance = $this->createAttendance($user);

        $request = CorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'request_user' => $user->id,
            'status' => 0,
            'reason' => '詳細テスト',
        ]);

        CorrectionRequestItem::create([
            'request_id' => $request->id,
            'change_type' => 'clock_in_at',
            'before_value' => '09:00',
            'after_value' => '08:30',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/correction_request/' . $request->id);

        $response->assertStatus(200);
        $response->assertSee('08:30', false);
    }

    public function test_admin_can_approve_request_and_attendance_is_updated(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createMember();

        $attendance = $this->createAttendance($user);

        $request = CorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'request_user' => $user->id,
            'status' => 0,
            'reason' => '承認テスト',
        ]);

        CorrectionRequestItem::create([
            'request_id' => $request->id,
            'change_type' => 'clock_in_at',
            'before_value' => '09:00',
            'after_value' => '08:30',
        ]);

        $this->actingAs($admin)
            ->post('/admin/correction_request/' . $request->id . '/approve');

        $this->assertDatabaseHas('correction_requests', [
            'id' => $request->id,
            'status' => 1,
        ]);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
        ]);
    }

    private function createAdmin(): User
    {
        $admin = User::create([
            'name' => '管理者',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $admin->forceFill([
            'email_verified_at' => now(),
        ])->save();

        return $admin;
    }

    private function createMember(): User
    {
        $user = User::create([
            'name' => '山田太郎',
            'email' => uniqid() . '@example.com',
            'password' => Hash::make('password'),
            'role' => 'member',
        ]);

        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }

    private function createAttendance(User $user): Attendance
    {
        return Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-03',
            'clock_in_at' => CarbonImmutable::create(2026, 3, 3, 9),
            'clock_out_at' => CarbonImmutable::create(2026, 3, 3, 18),
            'status' => 3,
        ]);
    }
}
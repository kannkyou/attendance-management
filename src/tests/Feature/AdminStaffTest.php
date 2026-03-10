<?php

namespace Tests\Feature\Admin;

use Tests\TestCase;
use App\Models\User;
use App\Models\Attendance;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class AdminStaffTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_all_members_name_and_email(): void
    {
        $admin = $this->createAdmin();

        $user1 = $this->createMember('山田太郎', 'yamada@example.com');
        $user2 = $this->createMember('佐藤花子', 'sato@example.com');

        $response = $this->actingAs($admin)
            ->get('/admin/staff/list');

        $response->assertStatus(200);

        $response->assertSee('山田太郎', false);
        $response->assertSee('yamada@example.com', false);

        $response->assertSee('佐藤花子', false);
        $response->assertSee('sato@example.com', false);
    }

    public function test_admin_can_see_selected_user_attendance_list(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createMember('山田太郎', 'yamada@example.com');

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-03',
            'clock_in_at' => CarbonImmutable::create(2026,3,3,9),
            'clock_out_at' => CarbonImmutable::create(2026,3,3,18),
            'status' => 3,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/' . $user->id);

        $response->assertStatus(200);

        $response->assertSee('03/03', false);
        $response->assertSee('09:00', false);
        $response->assertSee('18:00', false);
    }

    public function test_previous_month_is_displayed_when_previous_button_clicked(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createMember();

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/' . $user->id . '?month=2026-02');

        $response->assertStatus(200);

        $response->assertSee('2026/02', false);
    }

    public function test_next_month_is_displayed_when_next_button_clicked(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createMember();

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/' . $user->id . '?month=2026-04');

        $response->assertStatus(200);

        $response->assertSee('2026/04', false);
    }

    public function test_admin_can_move_to_attendance_detail(): void
    {
        $admin = $this->createAdmin();
        $user = $this->createMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-03-03',
            'clock_in_at' => CarbonImmutable::create(2026,3,3,9),
            'clock_out_at' => CarbonImmutable::create(2026,3,3,18),
            'status' => 3,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/' . $user->id);

        $response->assertStatus(200);

        $response->assertSee(
            '/admin/attendance/2026-03-03?user_id=' . $user->id,
            false
        );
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

    private function createMember(
        string $name = '山田太郎',
        string $email = null
    ): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email ?? uniqid().'@example.com',
            'password' => Hash::make('password'),
            'role' => 'member',
        ]);

        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }
}
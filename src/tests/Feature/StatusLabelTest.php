<?php

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StatusLabelTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_is_displayed_as_off_duty_when_user_is_off_duty(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 9, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 9, 0, 0));

        $user = $this->createVerifiedMember();

        $response = $this->actingAs($user, 'web')->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('勤務外', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_status_is_displayed_as_working_when_user_is_working(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 9, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 9, 0, 0));

        $user = $this->createVerifiedMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => CarbonImmutable::today()->toDateString(),
            'clock_in_at' => CarbonImmutable::now(),
            'clock_out_at' => null,
            'note' => null,
            'status' => 1,
        ]);

        $response = $this->actingAs($user, 'web')->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('出勤中', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_status_is_displayed_as_on_break_when_user_is_on_break(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 12, 0, 0));
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 3, 10, 12, 0, 0));

        $user = $this->createVerifiedMember();

        Attendance::create([
            'user_id' => $user->id,
            'work_date' => CarbonImmutable::today()->toDateString(),
            'clock_in_at' => CarbonImmutable::today()->setTime(9, 0),
            'clock_out_at' => null,
            'note' => null,
            'status' => 2,
        ]);

        $response = $this->actingAs($user, 'web')->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('休憩中', false);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    public function test_status_is_displayed_as_finished_when_user_has_finished_work(): void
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
        $response->assertSee('退勤済', false);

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
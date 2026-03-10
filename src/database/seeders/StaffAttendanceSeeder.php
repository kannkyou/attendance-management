<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StaffAttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $staffs = [
            [
                'name' => '山田 太郎',
                'email' => 'taro@example.com',
            ],
            [
                'name' => '佐藤 花子',
                'email' => 'hanako@example.com',
            ],
            [
                'name' => '鈴木 一郎',
                'email' => 'ichiro@example.com',
            ],
        ];

        foreach ($staffs as $staffData) {
            $staff = User::updateOrCreate(
                ['email' => $staffData['email']],
                [
                    'name' => $staffData['name'],
                    'password' => Hash::make('password123'),
                    'role' => 'member',
                    'email_verified_at' => now(),
                ]
            );

            $startDate = Carbon::today()->subMonths(3)->startOfDay();
            $endDate = Carbon::today()->subDay()->startOfDay();

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                if ($date->isWeekend()) {
                    continue;
                }

                $clockInAt = $date->copy()->setTime(9, 0);
                $clockOutAt = $date->copy()->setTime(18, 0);

                $attendance = Attendance::updateOrCreate(
                    [
                        'user_id' => $staff->id,
                        'work_date' => $date->toDateString(),
                    ],
                    [
                        'clock_in_at' => $clockInAt,
                        'clock_out_at' => $clockOutAt,
                        'status' => 3,
                    ]
                );

                BreakTime::updateOrCreate(
                    [
                        'attendance_id' => $attendance->id,
                        'break_start_at' => $date->copy()->setTime(12, 0),
                    ],
                    [
                        'break_end_at' => $date->copy()->setTime(13, 0),
                    ]
                );
            }
        }
    }
}
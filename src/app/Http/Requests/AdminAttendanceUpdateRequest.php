<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;

class AdminAttendanceUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'clock_in_at' => ['nullable', 'date_format:H:i'],
            'clock_out_at' => ['nullable', 'date_format:H:i'],

            'break1_start_at' => ['nullable', 'date_format:H:i'],
            'break1_end_at' => ['nullable', 'date_format:H:i'],

            'break2_start_at' => ['nullable', 'date_format:H:i'],
            'break2_end_at' => ['nullable', 'date_format:H:i'],

            'note' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'clock_in_at.date_format' => '出勤時間もしくは退勤時間が不適切な値です',
            'clock_out_at.date_format' => '出勤時間もしくは退勤時間が不適切な値です',

            'break1_start_at.date_format' => '休憩時間が不適切な値です',
            'break1_end_at.date_format' => '休憩時間もしくは退勤時間が不適切な値です',

            'break2_start_at.date_format' => '休憩時間が不適切な値です',
            'break2_end_at.date_format' => '休憩時間もしくは退勤時間が不適切な値です',

            'note.required' => '備考を記入してください',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator) {
            $clockIn = $this->input('clock_in_at');
            $clockOut = $this->input('clock_out_at');

            $break1Start = $this->input('break1_start_at');
            $break1End = $this->input('break1_end_at');

            $break2Start = $this->input('break2_start_at');
            $break2End = $this->input('break2_end_at');

            // 1. 出勤・退勤の前後関係
            if ($clockIn && $clockOut && $clockIn >= $clockOut) {
                $validator->errors()->add('clock_in_at', '出勤時間もしくは退勤時間が不適切な値です');
            }

            // 2. 休憩開始が出勤前、または退勤後
            $this->validateBreakStartRange($validator, $break1Start, $clockIn, $clockOut, 'break1_start_at');
            $this->validateBreakStartRange($validator, $break2Start, $clockIn, $clockOut, 'break2_start_at');

            // 3. 休憩終了が退勤後
            $this->validateBreakEndRange($validator, $break1End, $clockOut, 'break1_end_at');
            $this->validateBreakEndRange($validator, $break2End, $clockOut, 'break2_end_at');

            // 4. 休憩開始 < 休憩終了
            $this->validateBreakOrder($validator, $break1Start, $break1End, 'break1_start_at');
            $this->validateBreakOrder($validator, $break2Start, $break2End, 'break2_start_at');

            // 5. 休憩1と休憩2の重複チェック
            $this->validateBreakOverlap(
                $validator,
                $break1Start,
                $break1End,
                $break2Start,
                $break2End
            );
        });
    }

    private function validateBreakStartRange(
        Validator $validator,
        ?string $breakStart,
        ?string $clockIn,
        ?string $clockOut,
        string $field
    ): void {
        if (!$breakStart) {
            return;
        }

        if ($clockIn && $breakStart < $clockIn) {
            $validator->errors()->add($field, '休憩時間が不適切な値です');
            return;
        }

        if ($clockOut && $breakStart > $clockOut) {
            $validator->errors()->add($field, '休憩時間が不適切な値です');
        }
    }

    private function validateBreakEndRange(
        Validator $validator,
        ?string $breakEnd,
        ?string $clockOut,
        string $field
    ): void {
        if (!$breakEnd || !$clockOut) {
            return;
        }

        if ($breakEnd > $clockOut) {
            $validator->errors()->add($field, '休憩時間もしくは退勤時間が不適切な値です');
        }
    }

    private function validateBreakOrder(
        Validator $validator,
        ?string $breakStart,
        ?string $breakEnd,
        string $field
    ): void {
        if (!$breakStart || !$breakEnd) {
            return;
        }

        if ($breakStart >= $breakEnd) {
            $validator->errors()->add($field, '休憩時間が不適切な値です');
        }
    }

    private function validateBreakOverlap(
        Validator $validator,
        ?string $break1Start,
        ?string $break1End,
        ?string $break2Start,
        ?string $break2End
    ): void {
        if (!$break1Start || !$break1End || !$break2Start || !$break2End) {
            return;
        }

        $isOverlapped = $break1Start < $break2End && $break2Start < $break1End;

        if ($isOverlapped) {
            $validator->errors()->add('break1_start_at', '休憩時間が重複しています');
        }
    }
}

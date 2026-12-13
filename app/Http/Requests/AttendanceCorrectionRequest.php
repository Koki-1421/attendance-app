<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceCorrectionRequest extends FormRequest
{
    /**
     * リクエストの実行を許可する。
     * アクセス権限の確認はルートやController側で行う。
     *
     * @return bool リクエストの許可状態
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 勤怠修正に関するバリデーションルールを定義する。
     *
     * @return array<string, array<int, string>> バリデーションルール
     */
    public function rules(): array
    {
        return [
            'new_clock_in' => [
                'required',
                'date_format:H:i',
            ],

            'new_clock_out' => [
                'required',
                'date_format:H:i',
                'after:new_clock_in',
            ],

            'new_break_in' => [
                'nullable',
                'array',
            ],

            'new_break_out' => [
                'nullable',
                'array',
            ],

            'new_break_in.*' => [
                'nullable',
                'required_with:new_break_out.*',
                'date_format:H:i',
                'after_or_equal:new_clock_in',
                'before:new_clock_out',
            ],

            'new_break_out.*' => [
                'nullable',
                'required_with:new_break_in.*',
                'date_format:H:i',
                'after:new_break_in.*',
                'before_or_equal:new_clock_out',
            ],

            'comment' => [
                'required',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * 勤怠修正に関する日本語のエラーメッセージを定義する。
     *
     * @return array<string, string> バリデーションメッセージ
     */
    public function messages(): array
    {
        return [
            'new_clock_in.required' => '出勤時間を入力してください',

            'new_clock_out.required' => '退勤時間を入力してください',

            'new_clock_in.date_format' => '出勤時間はHH:mm形式で入力してください',

            'new_clock_out.date_format' => '退勤時間はHH:mm形式で入力してください',

            'new_clock_out.after' => $this->routeIs('attendance.apply')
                    ? '出勤時間が不適切な値です'
                    : '出勤時間もしくは退勤時間が不適切な値です',

            'new_break_in.*.required_with' => '休憩開始時間を入力してください',

            'new_break_out.*.required_with' => '休憩終了時間を入力してください',

            'new_break_in.*.date_format' => '休憩開始時間はHH:mm形式で入力してください',

            'new_break_out.*.date_format' => '休憩終了時間はHH:mm形式で入力してください',

            'new_break_in.*.after_or_equal' => '休憩時間が不適切な値です',

            'new_break_in.*.before' => '休憩時間が不適切な値です',

            'new_break_out.*.after' => '休憩時間が不適切な値です',

            'new_break_out.*.before_or_equal' => '休憩時間もしくは退勤時間が不適切な値です',

            'comment.required' => '備考を記入してください',

            'comment.string' => '備考は文字列で入力してください',

            'comment.max' => '備考は255文字以内で入力してください',
        ];
    }
}

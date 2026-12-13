<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceExportRequest extends FormRequest
{
    /**
     * 管理者にCSV出力を許可する。
     */
    public function authorize(): bool
    {
        return $this->user()?->admin_status === true;
    }

    /**
     * CSV出力対象のスタッフと年月を検証する。
     *
     * @return array<string, array>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                'min:1',
                Rule::exists('users', 'id')
                    ->where('admin_status', false),
            ],
            'year_month' => [
                'required',
                'date_format:Y-m',
            ],
        ];
    }

    /**
     * バリデーションエラーのメッセージを取得する。
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'スタッフを指定してください。',
            'user_id.integer' => 'スタッフIDは整数で指定してください。',
            'user_id.min' => 'スタッフIDは1以上で指定してください。',
            'user_id.exists' => '指定されたスタッフが見つかりませんでした。',
            'year_month.required' => '対象年月を指定してください。',
            'year_month.date_format' => '対象年月は YYYY-MM 形式で指定してください。',
        ];
    }
}

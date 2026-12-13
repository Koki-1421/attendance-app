<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy
{
    /**
     * 管理者にはすべての操作を許可する。
     *
     * @param  User  $user  認証ユーザー
     * @param  string  $ability  操作名
     * @return bool|null 認可結果
     */
    public function before(User $user, string $ability): ?bool
    {
        return $user->admin_status === true ? true : null;
    }

    /**
     * 本人の勤怠記録のみ更新を許可する。
     *
     * @param  User  $user  認証ユーザー
     * @param  AttendanceRecord  $attendanceRecord  対象の勤怠記録
     * @return bool 認可結果
     */
    public function update(
        User $user,
        AttendanceRecord $attendanceRecord
    ): bool {
        return $user->id === $attendanceRecord->user_id;
    }

    /**
     * 本人の勤怠記録のみ削除を許可する。
     *
     * @param  User  $user  認証ユーザー
     * @param  AttendanceRecord  $attendanceRecord  対象の勤怠記録
     * @return bool 認可結果
     */
    public function delete(
        User $user,
        AttendanceRecord $attendanceRecord
    ): bool {
        return $user->id === $attendanceRecord->user_id;
    }
}

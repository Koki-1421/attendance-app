<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexAttendanceRecordRequest;
use App\Http\Requests\Api\V1\StoreAttendanceRecordRequest;
use App\Http\Requests\Api\V1\UpdateAttendanceRecordRequest;
use App\Http\Resources\AttendanceRecordResource;
use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AttendanceRecordController extends Controller
{
    /**
     * 勤怠一覧を検索条件に応じて取得する。
     *
     * @param  IndexAttendanceRecordRequest  $request  検証済みリクエスト
     * @return AnonymousResourceCollection ページネーション付き勤怠一覧
     */
    public function index(
        IndexAttendanceRecordRequest $request
    ): AnonymousResourceCollection {
        $validated = $request->validated();

        $perPage = (int) ($validated['per_page'] ?? 20);
        $page = (int) ($validated['page'] ?? 1);

        $attendanceRecords = AttendanceRecord::with(['user', 'breaks'])
            ->when(
                $validated['user_id'] ?? null,
                fn (Builder $query, int|string $userId): Builder => $query->where('user_id', $userId)
            )
            ->when(
                $validated['date'] ?? null,
                fn (Builder $query, string $date): Builder => $query->whereDate('date', $date)
            )
            ->when(
                $validated['month'] ?? null,
                function (Builder $query, string $month): Builder {
                    $date = Carbon::createFromFormat('!Y-m', $month);

                    return $query->whereBetween('date', [
                        $date->copy()->startOfMonth()->toDateString(),
                        $date->copy()->endOfMonth()->toDateString(),
                    ]);
                }
            )
            ->latest('date')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page)
            ->withQueryString();

        return AttendanceRecordResource::collection($attendanceRecords);
    }

    /**
     * 指定された勤怠記録の詳細を取得する。
     *
     * @param  AttendanceRecord  $attendanceRecord  対象の勤怠記録
     * @return AttendanceRecordResource 勤怠詳細
     */
    public function show(
        AttendanceRecord $attendanceRecord
    ): AttendanceRecordResource {
        $attendanceRecord->load([
            'user',
            'breaks',
            'attendanceCorrectRequests',
        ]);

        return new AttendanceRecordResource($attendanceRecord);
    }

    /**
     * 認証ユーザーの勤怠記録を登録する。
     *
     * @param  StoreAttendanceRecordRequest  $request  検証済みリクエスト
     * @return JsonResponse 登録結果
     */
    public function store(
        StoreAttendanceRecordRequest $request
    ): JsonResponse {
        $attendanceRecord = $request->user()
            ->attendanceRecords()
            ->create($request->validated());

        $attendanceRecord->refresh();
        $attendanceRecord->load(['user', 'breaks']);

        return (new AttendanceRecordResource($attendanceRecord))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * 指定された勤怠記録を部分更新する。
     *
     * @param  UpdateAttendanceRecordRequest  $request  検証済みリクエスト
     * @param  AttendanceRecord  $attendanceRecord  対象の勤怠記録
     * @return AttendanceRecordResource 更新結果
     */
    public function update(
        UpdateAttendanceRecordRequest $request,
        AttendanceRecord $attendanceRecord
    ): AttendanceRecordResource {
        $this->authorize('update', $attendanceRecord);

        $attendanceRecord->update($request->validated());

        $attendanceRecord->refresh();
        $attendanceRecord->load(['user', 'breaks']);

        return new AttendanceRecordResource($attendanceRecord);
    }

    /**
     * 指定された勤怠記録と関連データを削除する。
     *
     * @param  AttendanceRecord  $attendanceRecord  対象の勤怠記録
     * @return Response ボディなしの削除結果
     */
    public function destroy(
        AttendanceRecord $attendanceRecord
    ): Response {
        $this->authorize('delete', $attendanceRecord);

        $attendanceRecord->delete();

        return response()->noContent();
    }
}

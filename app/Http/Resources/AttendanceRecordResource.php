<?php

namespace App\Http\Resources;

use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceRecordResource extends JsonResource
{
    /**
     * 勤怠記録と関連情報をAPIレスポンス用に整形する。
     *
     * @param  Request  $request  HTTPリクエスト
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $attendanceService = app(AttendanceService::class);

        $isDetail = $this->resource->relationLoaded(
            'attendanceCorrectRequests'
        );

        $breakMinutes = $this->resource->relationLoaded('breaks')
            ? $attendanceService->calculateBreakMinutes($this->resource)
            : null;

        $workingMinutes = $breakMinutes !== null
            ? $attendanceService->calculateWorkingMinutes(
                $this->resource,
                $breakMinutes
            )
            : null;

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,

            'user_name' => $this->when(
                ! $isDetail && $this->resource->relationLoaded('user'),
                fn () => $this->user->name
            ),

            'user' => $this->when(
                $isDetail,
                fn () => new UserResource($this->whenLoaded('user'))
            ),

            'date' => $this->date->format('Y-m-d'),
            'clock_in' => $this->clock_in,
            'clock_out' => $this->clock_out,

            'total_time' => $workingMinutes !== null
                ? $attendanceService->formatMinutes($workingMinutes)
                : null,

            'total_break_time' => $breakMinutes !== null
                ? $attendanceService->formatMinutes($breakMinutes)
                : null,

            'comment' => $this->comment,

            'breaks' => $this->when(
                $isDetail,
                fn () => AttendanceBreakResource::collection(
                    $this->whenLoaded('breaks')
                )
            ),

            'applications' => ApplicationResource::collection(
                $this->whenLoaded('attendanceCorrectRequests')
            ),
        ];
    }
}

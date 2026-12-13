<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceExportRequest;
use App\Models\AttendanceRecord;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminStaffController extends Controller
{
    /**
     * 一般ユーザーのスタッフ一覧を表示する。
     *
     * @return View スタッフ一覧画面
     */
    public function index(): View
    {
        $users = User::where('admin_status', false)->get();

        return view('admin.staff-list', compact('users'));
    }

    /**
     * 指定したスタッフの月次勤怠一覧を表示する。
     *
     * @param  Request  $request  表示対象月を含むリクエスト
     * @param  int  $id  対象スタッフのユーザーID
     * @param  AttendanceService  $attendanceService  共通勤怠処理
     * @return View スタッフ別月次勤怠一覧画面
     */
    public function attendanceList(
        Request $request,
        int $id,
        AttendanceService $attendanceService
    ): View {
        $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
        ]);

        $user = User::where('admin_status', false)
            ->findOrFail($id);

        $date = $request->filled('date')
            ? Carbon::parse($request->input('date'))->startOfMonth()
            : now()->startOfMonth();

        $previousMonth = $date->copy()->subMonth()->format('Y-m-d');
        $nextMonth = $date->copy()->addMonth()->format('Y-m-d');

        $attendanceRecords = $this->getMonthlyAttendanceRecords(
            $user,
            $date
        );

        $formattedAttendanceRecords = $attendanceService->formatMonthlyRecords(
            $attendanceRecords,
            $date
        );

        return view('admin.staff-attendance-list', compact(
            'user',
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }

    /**
     * 指定したスタッフの月次勤怠をCSV形式で出力する。
     *
     * @param  AttendanceExportRequest  $request  CSV出力条件
     * @param  AttendanceService  $attendanceService  共通勤怠処理
     * @return StreamedResponse CSVダウンロードレスポンス
     */
    public function export(
        AttendanceExportRequest $request,
        AttendanceService $attendanceService
    ): StreamedResponse {
        $validated = $request->validated();

        $user = User::where('admin_status', false)
            ->findOrFail($validated['user_id']);

        $date = Carbon::createFromFormat(
            '!Y-m',
            $validated['year_month']
        );

        $records = $this->getMonthlyAttendanceRecords(
            $user,
            $date
        );

        $formattedRecords = $attendanceService->formatMonthlyRecords(
            $records,
            $date
        );

        $filename = sprintf(
            'attendance_%d_%s.csv',
            $user->id,
            $date->format('Y-m')
        );

        return response()->streamDownload(
            function () use ($formattedRecords): void {
                $stream = fopen('php://output', 'w');

                fwrite($stream, "\xEF\xBB\xBF");

                fputcsv(
                    $stream,
                    ['日付', '出勤', '退勤', '休憩', '合計'],
                    ',',
                    '"',
                    '',
                    "\r\n"
                );

                foreach ($formattedRecords as $record) {
                    fputcsv(
                        $stream,
                        [
                            $record['date'],
                            $record['clock_in'],
                            $record['clock_out'],
                            $record['total_break_time'] ?? '',
                            $record['total_time'] ?? '',
                        ],
                        ',',
                        '"',
                        '',
                        "\r\n"
                    );
                }

                fclose($stream);
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'no-store, private',
            ]
        );
    }

    /**
     * 指定したスタッフの月次勤怠と休憩記録を取得する。
     *
     * @param  User  $user  対象スタッフ
     * @param  Carbon  $date  対象年月
     * @return Collection<int, AttendanceRecord>
     */
    private function getMonthlyAttendanceRecords(
        User $user,
        Carbon $date
    ): Collection {
        return AttendanceRecord::with('breaks')
            ->where('user_id', $user->id)
            ->whereBetween('date', [
                $date->copy()->startOfMonth()->toDateString(),
                $date->copy()->endOfMonth()->toDateString(),
            ])
            ->orderBy('date')
            ->get();
    }
}

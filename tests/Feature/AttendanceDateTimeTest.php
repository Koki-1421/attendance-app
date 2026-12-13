<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceDateTimeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 勤怠打刻画面に現在の日時が
     * 正しい形式で表示される。
     */
    public function test_current_datetime_is_displayed(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->travelTo(
            Carbon::create(2026, 12, 13, 9, 30, 0, 'Asia/Tokyo')
        );

        $response = $this->actingAs($user)
            ->get('/attendance');

        $response->assertOk();

        $response->assertSee('2026年12月13日(日)');
        $response->assertSee('09:30');

        $this->travelBack();
    }
}

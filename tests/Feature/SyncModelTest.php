<?php

namespace Tests\Feature;

use App\Models\Sync;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculate_next_run_at_returns_null_for_manual(): void
    {
        $sync = new Sync();
        $result = $sync->calculateNextRunAt('manual');
        $this->assertNull($result);
    }

    public function test_calculate_next_run_at_returns_one_hour_ahead_for_hourly(): void
    {
        $sync = new Sync();
        $before = now()->addHour()->subMinute();
        $result = $sync->calculateNextRunAt('hourly');
        $after = now()->addHour()->addMinute();

        $this->assertNotNull($result);
        $this->assertTrue($result->between($before, $after));
    }

    public function test_calculate_next_run_at_returns_today_for_daily_future_time(): void
    {
        $sync = new Sync();
        Carbon::setTestNow('2026-01-15 08:00:00');

        $result = $sync->calculateNextRunAt('daily', ['time' => '14:00']);

        $this->assertNotNull($result);
        $this->assertEquals('2026-01-15', $result->toDateString());
        $this->assertEquals('14:00', $result->format('H:i'));

        Carbon::setTestNow();
    }

    public function test_calculate_next_run_at_returns_tomorrow_for_daily_past_time(): void
    {
        $sync = new Sync();
        Carbon::setTestNow('2026-01-15 16:00:00');

        $result = $sync->calculateNextRunAt('daily', ['time' => '14:00']);

        $this->assertNotNull($result);
        $this->assertEquals('2026-01-16', $result->toDateString());
        $this->assertEquals('14:00', $result->format('H:i'));

        Carbon::setTestNow();
    }

    public function test_calculate_next_run_at_returns_null_for_unknown_type(): void
    {
        $sync = new Sync();
        $result = $sync->calculateNextRunAt('unknown_type');
        $this->assertNull($result);
    }

    public function test_calculate_next_run_at_weekly_returns_correct_day(): void
    {
        $sync = new Sync();
        // Fix to a known Wednesday (day 3 in Carbon ISO)
        Carbon::setTestNow('2026-01-14 09:00:00'); // Wednesday

        // Ask for next Monday (day 1)
        $result = $sync->calculateNextRunAt('weekly', ['day' => '1', 'time' => '09:00']);

        $this->assertNotNull($result);
        $this->assertEquals(1, $result->dayOfWeekIso); // Monday

        Carbon::setTestNow();
    }
}

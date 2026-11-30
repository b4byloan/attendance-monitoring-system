<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;
use DateTimeZone;
use Throwable;

/**
 * Evaluates gate scans against the times configured in System Settings using
 * the school timezone.
 *
 * Rules
 *  - A check-in at or before `checkin_cutoff_time` (plus the optional grace in
 *    `late_threshold_minutes`) is on time.
 *  - A check-in after that moment is late; `late_minutes` counts the minutes
 *    past the cutoff (so 07:45 cutoff scanned at 08:10 records 25 minutes).
 *  - When no check-in cutoff is configured, check-ins are never late.
 *  - A check-out before `checkout_start_time` is flagged `early_out`; a
 *    check-out after `checkout_cutoff_time` is flagged `after_cutoff`. Both are
 *    still recorded — the flags only describe the timing.
 *  - Unset window times leave the matching flag false.
 */
final class AttendanceRules
{
    public const CHECK_IN = 'check_in';

    public const CHECK_OUT = 'check_out';

    public function __construct(private readonly Setting $settings) {}

    public static function make(?Setting $settings = null): self
    {
        return new self($settings ?? Setting::current());
    }

    /**
     * Convert a moment into the school timezone used for every comparison.
     */
    public function localize(CarbonInterface|DateTimeInterface $moment): CarbonImmutable
    {
        return CarbonImmutable::instance($moment)->setTimezone($this->timezone());
    }

    /**
     * @return array{is_late: bool, late_minutes: int|null, early_out: bool, after_cutoff: bool}
     */
    public function evaluate(string $type, CarbonInterface|DateTimeInterface $scannedAt): array
    {
        $result = [
            'is_late' => false,
            'late_minutes' => null,
            'early_out' => false,
            'after_cutoff' => false,
        ];

        $local = $this->localize($scannedAt);
        // Compare at minute precision: a scan at 08:00:59 is still "08:00" when
        // the cutoff is 08:00, so seconds in the timestamp cannot flip the flag.
        $scanMinutes = $local->hour * 60 + $local->minute;

        if ($type === self::CHECK_IN) {
            $cutoff = $this->minutes($this->settings->checkin_cutoff_time);

            if ($cutoff !== null && $scanMinutes > $cutoff + $this->graceMinutes()) {
                $result['is_late'] = true;
                $result['late_minutes'] = $scanMinutes - $cutoff;
            }

            return $result;
        }

        $start = $this->minutes($this->settings->checkout_start_time);
        $cutoff = $this->minutes($this->settings->checkout_cutoff_time);

        $result['early_out'] = $start !== null && $scanMinutes < $start;
        $result['after_cutoff'] = $cutoff !== null && $scanMinutes > $cutoff;

        return $result;
    }

    /**
     * Late occurrences a student may collect before being flagged. Zero
     * disables flagging.
     */
    public function lateFlagThreshold(): int
    {
        return max(0, (int) ($this->settings->late_flag_threshold ?? 3));
    }

    private function timezone(): string
    {
        $timezone = trim((string) $this->settings->timezone);

        if ($timezone === '') {
            return (string) config('app.timezone', 'UTC');
        }

        try {
            new DateTimeZone($timezone);

            return $timezone;
        } catch (Throwable) {
            return (string) config('app.timezone', 'UTC');
        }
    }

    private function minutes(?string $time): ?int
    {
        if ($time === null || trim($time) === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2}):(\d{2})/', trim($time), $matches) !== 1) {
            return null;
        }

        return ((int) $matches[1]) * 60 + ((int) $matches[2]);
    }

    private function graceMinutes(): int
    {
        return max(0, (int) ($this->settings->late_threshold_minutes ?? 0));
    }
}

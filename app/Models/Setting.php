<?php

namespace App\Models;

use App\Casts\HourMinute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Setting extends Model
{
    protected $fillable = [
        'school_name', 'school_logo_path', 'school_address', 'principal_name',
        'school_contact_number', 'school_email', 'academic_year', 'timezone',
        'school_start_time', 'school_end_time',
        'checkin_start_time', 'checkin_cutoff_time', 'checkout_start_time', 'checkout_cutoff_time',
        'late_threshold_minutes',
        'late_flag_threshold',
        'qr_format', 'qr_default_size',
        'sms_provider', 'sms_sender_name', 'sms_enabled',
    ];

    protected $casts = [
        'sms_enabled' => 'boolean',
        'school_start_time' => HourMinute::class,
        'school_end_time' => HourMinute::class,
        'checkin_start_time' => HourMinute::class,
        'checkin_cutoff_time' => HourMinute::class,
        'checkout_start_time' => HourMinute::class,
        'checkout_cutoff_time' => HourMinute::class,
    ];

    public static function current(): self
    {
        return static::firstOrCreate([], [
            'academic_year' => now()->year.'-'.(now()->year + 1),
        ]);
    }

    /**
     * Number of late check-ins a student may collect before being flagged.
     */
    public function lateFlagThreshold(): int
    {
        return max(0, (int) ($this->late_flag_threshold ?? 3));
    }

    /**
     * Public URL for the uploaded school logo.
     *
     * The URL is derived from the incoming request (asset()) rather than
     * config('app.url'), so it follows the host and scheme the browser used —
     * including an ngrok tunnel or a reverse proxy that sends
     * X-Forwarded-Proto/Host. Nothing here hard-codes localhost or a tunnel
     * domain. Stored files live on the public disk, which is served from
     * /storage by `php artisan storage:link`.
     */
    public function getSchoolLogoUrlAttribute(): ?string
    {
        return filled($this->school_logo_path)
            ? asset('storage/'.$this->school_logo_path)
            : null;
    }

    /**
     * Whether the stored logo path still exists on the public disk. A missing
     * file usually means storage:link was never run or the file was removed.
     */
    public function hasSchoolLogoFile(): bool
    {
        return filled($this->school_logo_path)
            && Storage::disk('public')->exists($this->school_logo_path);
    }
}

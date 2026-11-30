<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'type',
        'recorded_by',
        'source',
        'device_identifier',
        'scanned_at',
        'attendance_date',
        'is_late',
        'late_minutes',
        'early_out',
        'after_cutoff',
        'synced_at',
        'sms_status',
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
        'attendance_date' => 'date',
        'is_late' => 'boolean',
        'late_minutes' => 'integer',
        'early_out' => 'boolean',
        'after_cutoff' => 'boolean',
        'synced_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function smsNotifications()
    {
        return $this->hasMany(SmsNotification::class);
    }

    /**
     * Late check-ins only (check-in scans recorded after the configured cutoff).
     *
     * @param  Builder<self>  $query
     */
    public function scopeLate(Builder $query): Builder
    {
        return $query->where('is_late', true);
    }

    /**
     * Short label describing the timing flag, or null when the scan was on time.
     */
    public function timingLabel(): ?string
    {
        if ($this->is_late) {
            return $this->late_minutes ? 'Late (+'.$this->late_minutes.' min)' : 'Late';
        }

        if ($this->early_out) {
            return 'Early out';
        }

        if ($this->after_cutoff) {
            return 'After cutoff';
        }

        return null;
    }

    public function hasTimingFlag(): bool
    {
        return $this->is_late || $this->early_out || $this->after_cutoff;
    }

    public function refreshSmsStatus(): void
    {
        $statuses = $this->smsNotifications()->pluck('status');

        if ($statuses->isEmpty()) {
            $this->update(['sms_status' => 'not_applicable']);

            return;
        }

        if ($statuses->contains('pending')) {
            return;
        }

        $this->update([
            'sms_status' => $statuses->contains('failed') ? 'failed' : 'sent',
        ]);
    }
}

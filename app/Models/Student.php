<?php

namespace App\Models;

use App\Observers\StudentObserver;
use App\Services\QrCodeService;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy(StudentObserver::class)]
class Student extends Model
{
    use HasFactory;

    /**
     * Suffixes accepted by the student forms (dropdown options).
     *
     * @var list<string>
     */
    public const SUFFIXES = ['Jr.', 'Sr.', 'II', 'III', 'IV', 'V'];

    protected $fillable = [
        'lrn',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'section_id',
        'qr_code',
        'photo_path',
        'status',
        'user_id',
    ];

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function guardians()
    {
        return $this->belongsToMany(Guardian::class, 'guardian_student');
    }

    public function attendanceRecords()
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /**
     * Late check-ins only, used for the late count and threshold flag.
     */
    public function lateCheckIns(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class)
            ->where('type', 'check_in')
            ->where('is_late', true);
    }

    /**
     * Total late check-ins. When the query uses withCount('attendanceRecords as
     * late_count') the pre-computed value is reused to avoid N+1 queries.
     */
    public function getLateCountAttribute(): int
    {
        return (int) ($this->attributes['late_count'] ?? $this->lateCheckIns()->count());
    }

    /**
     * Whether the student has reached the configured late threshold.
     */
    public function isLateFlaggedAgainst(int $threshold): bool
    {
        return $threshold > 0 && $this->late_count >= $threshold;
    }

    public function subjectAttendanceRecords()
    {
        return $this->hasMany(SubjectAttendanceRecord::class);
    }

    public function linkRequests(): HasMany
    {
        return $this->hasMany(GuardianLinkRequest::class);
    }

    /**
     * Find a student from the text decoded off a QR code or typed by a
     * hardware scanner. Scanners frequently append a line break, and some
     * send letters in the wrong case, so the lookup tolerates both before
     * declaring the code unrecognised.
     */
    public static function findByQrCode(string $scannedToken): ?self
    {
        $token = preg_replace('/[\x00-\x1F\x7F]|\x{200B}|\x{FEFF}/u', '', $scannedToken) ?? $scannedToken;
        $token = trim($token);

        if ($token === '') {
            return null;
        }

        return static::query()->where('qr_code', $token)->first()
            ?? static::query()->whereRaw('LOWER(qr_code) = ?', [mb_strtolower($token)])->first();
    }

    /**
     * Find an active student record that matches the details a student or
     * guardian entered. LRN, first/last name, section and the section's
     * grade level must match; the middle name or its initial and suffix must match too.
     *
     * Every comparison is case-, spacing- and punctuation-tolerant so a
     * difference in capitalisation (records are stored in upper case, typed
     * details may not be) can never block a valid student.
     *
     * When $matchMiddleNameByFirstLetter is enabled (student registration),
     * an initial and a full middle name are interchangeable: the inputs only
     * have to agree on the first letter, because the admin may have saved the
     * record as "D" while the student types "Dela Cruz" or the other way round.
     */
    public static function matchSchoolRecord(
        string $lrn,
        string $firstName,
        string $lastName,
        int $sectionId,
        string $gradeLevel,
        ?string $middleName = null,
        ?string $suffix = null,
        bool $matchMiddleNameByFirstLetter = false,
    ): ?self {
        $normalizeLrn = fn (?string $value): string => preg_replace('/\D+/', '', (string) $value) ?? '';

        $student = static::query()
            ->with('section')
            ->where('lrn', $normalizeLrn($lrn))
            ->first();

        if (! $student) {
            return null;
        }

        $normalize = function (?string $value): string {
            $collapsed = preg_replace('/\s+/u', ' ', trim((string) $value)) ?? '';

            return mb_strtoupper($collapsed, 'UTF-8');
        };
        $normalizeMiddleName = fn (?string $value): string => mb_strtoupper(
            preg_replace('/[^\p{L}\p{N}]+/u', '', (string) $value) ?? '',
            'UTF-8',
        );
        $normalizeSuffix = fn (?string $value): string => mb_strtoupper(
            preg_replace('/[^a-z0-9]/i', '', (string) $value) ?? '',
            'UTF-8',
        );
        // "Grade 10", "grade10" and "10" all refer to the same grade level.
        $normalizeGrade = function (?string $value): string {
            $value = (string) $value;

            return preg_match('/(\d{1,2})/', $value, $matches)
                ? $matches[1]
                : mb_strtoupper(preg_replace('/\s+/u', ' ', trim($value)) ?? '', 'UTF-8');
        };

        $nameMatches = $normalize($student->first_name) === $normalize($firstName)
            && $normalize($student->last_name) === $normalize($lastName);

        $studentMiddleName = $normalizeMiddleName($student->middle_name);
        $providedMiddleName = $normalizeMiddleName($middleName);

        if ($matchMiddleNameByFirstLetter) {
            // Initial or full middle name, either way round: the first letter
            // is what ties the registration to the admin-entered record.
            $middleMatches = $middleName === null
                || ($studentMiddleName !== ''
                    && $providedMiddleName !== ''
                    && mb_substr($studentMiddleName, 0, 1, 'UTF-8') === mb_substr($providedMiddleName, 0, 1, 'UTF-8'));
        } else {
            $middleMatches = $middleName === null
                || $studentMiddleName === $providedMiddleName
                || (mb_strlen($providedMiddleName, 'UTF-8') === 1
                    && mb_substr($studentMiddleName, 0, 1, 'UTF-8') === $providedMiddleName);
        }

        $suffixMatches = $suffix === null
            || $normalizeSuffix($student->suffix) === $normalizeSuffix($suffix);

        $sectionMatches = (int) $student->section_id === $sectionId;
        $gradeMatches = $normalizeGrade($student->section?->grade_level) === $normalizeGrade($gradeLevel);

        return $nameMatches && $middleMatches && $suffixMatches && $sectionMatches && $gradeMatches ? $student : null;
    }

    /**
     * Render this student's QR code as an inline PNG data URI for previews.
     */
    public function qrCodeDataUri(?int $size = null): string
    {
        return app(QrCodeService::class)->dataUri($this->qr_code, $size);
    }

    public function getFullNameAttribute(): string
    {
        return collect([$this->first_name, $this->middle_name, $this->last_name, $this->suffix])
            ->filter()
            ->implode(' ');
    }
}

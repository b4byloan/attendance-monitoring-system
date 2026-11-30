<?php

use App\Exports\AttendanceExport;
use App\Models\AttendanceRecord;
use App\Models\Guardian;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Services\AttendanceRules;
use Carbon\Carbon;

function lateFixture(): array
{
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $section = Section::create([
        'name' => 'Grade 10 - Rizal',
        'grade_level' => 'Grade 10',
        'school_year' => '2026-2027',
        'max_capacity' => 50,
    ]);

    $student = Student::create([
        'lrn' => '123456789801',
        'first_name' => 'Late',
        'middle_name' => 'Tracking',
        'last_name' => 'Student',
        'section_id' => $section->id,
        'qr_code' => 'late-tracking-qr',
        'status' => 'active',
    ]);

    return [$admin, $student, $section];
}

function lateSettings(array $overrides = []): Setting
{
    $settings = Setting::current();
    $settings->update(array_merge([
        'timezone' => 'Asia/Manila',
        'checkin_start_time' => '07:00',
        'checkin_cutoff_time' => '08:00',
        'checkout_start_time' => '17:00',
        'checkout_cutoff_time' => '19:00',
        'late_threshold_minutes' => 0,
        'late_flag_threshold' => 3,
    ], $overrides));

    return $settings->fresh();
}

it('marks check-ins late only after the cutoff and optional grace', function () {
    $rules = AttendanceRules::make(lateSettings(['late_threshold_minutes' => 10]));

    $before = $rules->evaluate(AttendanceRules::CHECK_IN, Carbon::parse('2026-11-30 07:30:00', 'Asia/Manila'));
    $atCutoff = $rules->evaluate(AttendanceRules::CHECK_IN, Carbon::parse('2026-11-30 08:00:59', 'Asia/Manila'));
    $withinGrace = $rules->evaluate(AttendanceRules::CHECK_IN, Carbon::parse('2026-11-30 08:10:00', 'Asia/Manila'));
    $late = $rules->evaluate(AttendanceRules::CHECK_IN, Carbon::parse('2026-11-30 08:25:00', 'Asia/Manila'));

    expect($before['is_late'])->toBeFalse()
        ->and($before['late_minutes'])->toBeNull()
        ->and($atCutoff['is_late'])->toBeFalse()
        ->and($withinGrace['is_late'])->toBeFalse()
        ->and($late['is_late'])->toBeTrue()
        ->and($late['late_minutes'])->toBe(25);
});

it('compares scans against the school timezone', function () {
    $rules = AttendanceRules::make(lateSettings());

    // 00:30 UTC is 08:30 in Asia/Manila, 30 minutes past the 08:00 cutoff.
    $result = $rules->evaluate(AttendanceRules::CHECK_IN, Carbon::parse('2026-11-30 00:30:00', 'UTC'));

    expect($result['is_late'])->toBeTrue()
        ->and($result['late_minutes'])->toBe(30);
});

it('never marks a check-in late without a configured cutoff', function () {
    $rules = AttendanceRules::make(lateSettings(['checkin_cutoff_time' => null]));

    $result = $rules->evaluate(AttendanceRules::CHECK_IN, Carbon::parse('2026-11-30 23:00:00', 'Asia/Manila'));

    expect($result['is_late'])->toBeFalse()
        ->and($result['late_minutes'])->toBeNull();
});

it('flags check-outs outside the configured checkout window', function () {
    $rules = AttendanceRules::make(lateSettings());

    $early = $rules->evaluate(AttendanceRules::CHECK_OUT, Carbon::parse('2026-11-30 16:00:00', 'Asia/Manila'));
    $onTime = $rules->evaluate(AttendanceRules::CHECK_OUT, Carbon::parse('2026-11-30 17:30:00', 'Asia/Manila'));
    $after = $rules->evaluate(AttendanceRules::CHECK_OUT, Carbon::parse('2026-11-30 19:30:00', 'Asia/Manila'));

    expect($early['early_out'])->toBeTrue()
        ->and($early['after_cutoff'])->toBeFalse()
        ->and($onTime['early_out'])->toBeFalse()
        ->and($onTime['after_cutoff'])->toBeFalse()
        ->and($after['early_out'])->toBeFalse()
        ->and($after['after_cutoff'])->toBeTrue();
});

it('records late check-ins from the gate scanner', function () {
    [$admin, $student] = lateFixture();
    lateSettings();

    $this->travelTo(Carbon::parse('2026-11-30 08:30:00', 'Asia/Manila'));

    $this->actingAs($admin)
        ->postJson(route('scanner.verify'), ['token' => $student->qr_code])
        ->assertOk()
        ->assertJsonPath('attendance', 'check_in')
        ->assertJsonPath('is_late', true)
        ->assertJsonPath('late_minutes', 30)
        ->assertJsonPath('timing', 'Late (+30 min)');

    $record = AttendanceRecord::firstOrFail();

    expect($record->is_late)->toBeTrue()
        ->and($record->late_minutes)->toBe(30)
        ->and($record->attendance_date->toDateString())->toBe('2026-11-30');
});

it('records on-time check-ins and checkout window flags from the scanner', function () {
    [$admin, $student] = lateFixture();
    lateSettings();

    $this->travelTo(Carbon::parse('2026-11-30 07:30:00', 'Asia/Manila'));
    $this->actingAs($admin)
        ->postJson(route('scanner.verify'), ['token' => $student->qr_code])
        ->assertOk()
        ->assertJsonPath('is_late', false);

    expect(AttendanceRecord::where('type', 'check_in')->firstOrFail()->is_late)->toBeFalse();

    // Check-out before the 17:00 window opens.
    $this->travelTo(Carbon::parse('2026-11-30 16:00:00', 'Asia/Manila'));
    $this->actingAs($admin)
        ->postJson(route('scanner.verify'), ['token' => $student->qr_code])
        ->assertOk()
        ->assertJsonPath('attendance', 'check_out')
        ->assertJsonPath('early_out', true);

    $second = Student::create([
        'lrn' => '123456789802',
        'first_name' => 'Window',
        'middle_name' => 'Check',
        'last_name' => 'Student',
        'section_id' => $student->section_id,
        'qr_code' => 'late-tracking-qr-2',
        'status' => 'active',
    ]);

    $this->travelTo(Carbon::parse('2026-11-30 07:45:00', 'Asia/Manila'));
    $this->actingAs($admin)
        ->postJson(route('scanner.verify'), ['token' => $second->qr_code])
        ->assertOk();

    // Check-out after the 19:00 cutoff is still recorded, marked after_cutoff.
    $this->travelTo(Carbon::parse('2026-11-30 19:30:00', 'Asia/Manila'));
    $this->actingAs($admin)
        ->postJson(route('scanner.verify'), ['token' => $second->qr_code])
        ->assertOk()
        ->assertJsonPath('after_cutoff', true);
});

it('counts late check-ins and flags the student at the threshold across views', function () {
    [$admin, $student] = lateFixture();
    lateSettings(['late_flag_threshold' => 2]);

    $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true]);
    $student->update(['user_id' => $studentUser->id]);

    $parentUser = User::factory()->create(['role' => 'parent', 'is_active' => true]);
    $guardian = Guardian::create([
        'first_name' => 'Late',
        'last_name' => 'Guardian',
        'phone_number' => '09171234567',
        'status' => 'active',
        'user_id' => $parentUser->id,
    ]);
    $guardian->students()->attach($student->id);

    foreach (['2026-11-24', '2026-11-25'] as $date) {
        AttendanceRecord::create([
            'student_id' => $student->id,
            'type' => 'check_in',
            'scanned_at' => $date.' 08:30:00',
            'attendance_date' => $date,
            'is_late' => true,
            'late_minutes' => 30,
        ]);
    }

    // On-time check-in and a check-out must not count towards the threshold.
    AttendanceRecord::create([
        'student_id' => $student->id,
        'type' => 'check_in',
        'scanned_at' => '2026-11-26 07:45:00',
        'attendance_date' => '2026-11-26',
        'is_late' => false,
    ]);
    AttendanceRecord::create([
        'student_id' => $student->id,
        'type' => 'check_out',
        'scanned_at' => '2026-11-24 17:30:00',
        'attendance_date' => '2026-11-24',
        'is_late' => false,
    ]);

    $fresh = $student->fresh();

    expect($fresh->late_count)->toBe(2)
        ->and($fresh->isLateFlaggedAgainst(2))->toBeTrue()
        ->and($fresh->isLateFlaggedAgainst(3))->toBeFalse();

    $this->actingAs($admin)->get(route('admin.students.show', $student))
        ->assertOk()
        ->assertSee('2 late check-ins')
        ->assertSee('Late threshold reached');

    $this->actingAs($parentUser)->get(route('parent.students.attendance', $student))
        ->assertOk()
        ->assertSee('Late (+30 min)')
        ->assertSee('Late threshold reached');

    $this->actingAs($studentUser)->get(route('student.attendance'))
        ->assertOk()
        ->assertSee('Late (+30 min)');

    $this->actingAs($admin)->get(route('admin.users.index', ['tab' => 'students']))
        ->assertOk()
        ->assertSee('data-late-flag="1"', false);
});

it('surfaces late data in the reports and exports', function () {
    [$admin, $student] = lateFixture();
    lateSettings();

    $record = AttendanceRecord::create([
        'student_id' => $student->id,
        'type' => 'check_in',
        'scanned_at' => now()->toDateString().' 08:15:00',
        'attendance_date' => now()->toDateString(),
        'is_late' => true,
        'late_minutes' => 15,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.reports.index'))
        ->assertOk()
        ->assertSee('Late Check-Ins')
        ->assertSee('Late (+15 min)');

    $record->load('student.section');
    $export = new AttendanceExport(collect([$record]));

    expect($export->headings())->toContain('Timing')
        ->and($export->map($record)[7])->toBe('Late (+15 min)');
});

it('shows late totals on the admin and guard dashboards', function () {
    [$admin, $student] = lateFixture();
    lateSettings(['late_flag_threshold' => 1]);

    $guard = User::factory()->create(['role' => 'guard', 'is_active' => true]);

    // Pin the clock in the school timezone so "today" means the same date for
    // the record and for the dashboard queries (which run in Asia/Manila).
    $this->travelTo(Carbon::parse('2026-11-30 09:00:00', 'Asia/Manila'));

    AttendanceRecord::create([
        'student_id' => $student->id,
        'type' => 'check_in',
        'recorded_by' => $guard->id,
        'scanned_at' => '2026-11-30 08:30:00',
        'attendance_date' => '2026-11-30',
        'is_late' => true,
        'late_minutes' => 30,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Late Check-Ins Today')
        ->assertSee('Late Threshold Reached');

    $this->actingAs($guard)
        ->get(route('guard.dashboard'))
        ->assertOk()
        ->assertSee('Late Today')
        ->assertSee('Late (+30 min)');
});

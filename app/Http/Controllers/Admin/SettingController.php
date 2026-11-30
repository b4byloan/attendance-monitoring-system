<?php

namespace App\Http\Controllers\Admin;

use App\Casts\HourMinute;
use App\Http\Controllers\Concerns\LoadsNotificationBell;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\UploadEnvironment;
use App\Support\UploadErrorMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class SettingController extends Controller
{
    use LoadsNotificationBell;

    /**
     * Uploaded logos are written to the public disk so Laravel can serve them
     * from /storage without a controller, regardless of the default
     * FILESYSTEM_DISK (which points at the private local disk).
     */
    private const LOGO_DISK = 'public';

    private const LOGO_DIRECTORY = 'logos';

    /**
     * Laravel's file size rules are expressed in kilobytes, not bytes or
     * megabytes, so the 10 MB limit is declared once in kilobytes here.
     */
    private const MAX_LOGO_KILOBYTES = 10240;

    public function edit(): View
    {
        $settings = Setting::current();
        [$academicYearStart, $academicYearEnd] = array_pad(explode('-', $settings->academic_year, 2), 2, '');
        $apiKeyConfigured = filled(config('services.semaphore.api_key'));
        $logoMaxKilobytes = self::MAX_LOGO_KILOBYTES;
        $logoMaxMegabytes = intdiv(self::MAX_LOGO_KILOBYTES, 1024);

        return view('admin.settings.edit', compact(
            'settings',
            'academicYearStart',
            'academicYearEnd',
            'apiKeyConfigured',
            'logoMaxKilobytes',
            'logoMaxMegabytes'
        ))
            ->with('uploadProblems', UploadEnvironment::problems())
            ->with($this->notificationBellData());
    }

    public function update(Request $request): RedirectResponse
    {
        $settings = Setting::current();

        // <input type="time"> round-trips the stored HH:MM:SS value and submits
        // "08:00:00", which did not match the H:i validation rule even when the
        // field was untouched. Normalise every time field before validating.
        $timeFields = [
            'school_start_time', 'school_end_time',
            'checkin_start_time', 'checkin_cutoff_time',
            'checkout_start_time', 'checkout_cutoff_time',
        ];

        $request->merge(collect($timeFields)
            ->mapWithKeys(fn (string $field): array => [$field => $this->normalizeTime($request->input($field))])
            ->all());

        // Only a *chosen* file should ever produce an upload error. When the
        // form is submitted without a file, Symfony drops the UPLOAD_ERR_NO_FILE
        // entry and there is simply nothing to process.
        $logo = $request->file('logo');
        $uploadError = $logo instanceof UploadedFile
            ? $logo->getError()
            : $this->rawUploadError();

        if ($uploadError !== null && ($uploadMessage = UploadErrorMessages::for($uploadError)) !== null) {
            return back()->withInput()->withErrors(['logo' => $uploadMessage]);
        }

        $validated = $request->validate([
            'school_name' => ['required', 'string', 'max:255'],
            'school_address' => ['nullable', 'string', 'max:500'],
            'principal_name' => ['nullable', 'string', 'max:255'],
            'school_contact_number' => ['nullable', 'regex:/^09\d{9}$/'],
            'school_email' => ['nullable', 'email'],
            'academic_year_start' => ['required', 'integer', 'digits:4', 'min:1000', 'max:9999'],
            'academic_year_end' => ['required', 'integer', 'digits:4', 'min:1000', 'max:9999', Rule::in([(string) ((int) $request->input('academic_year_start') + 1)])],
            'timezone' => ['required', 'timezone'],
            'school_start_time' => ['nullable', 'date_format:H:i'],
            'school_end_time' => ['nullable', 'date_format:H:i'],
            'checkin_start_time' => ['nullable', 'date_format:H:i'],
            'checkin_cutoff_time' => ['nullable', 'date_format:H:i'],
            'checkout_start_time' => ['nullable', 'date_format:H:i'],
            'checkout_cutoff_time' => ['nullable', 'date_format:H:i'],
            'late_threshold_minutes' => ['nullable', 'integer', 'min:0', 'max:240'],
            'late_flag_threshold' => ['required', 'integer', 'min:1', 'max:100'],
            'qr_format' => ['required', 'in:png'],
            'qr_default_size' => ['required', 'integer', 'min:100', 'max:1000'],
            'sms_provider' => ['required', 'in:semaphore'],
            'sms_sender_name' => ['nullable', 'string', 'max:20'],
            'logo' => [
                'nullable',
                'bail',
                'image',
                'mimes:jpg,jpeg,png,gif,bmp,webp',
                'max:'.self::MAX_LOGO_KILOBYTES,
            ],
        ], [
            'academic_year_end.in' => 'The end year must be one year after the start year.',
            'logo.uploaded' => 'The logo could not be uploaded. The server rejected the file (its upload limit is '
                .ini_get('upload_max_filesize').'), so choose an image under '.intdiv(self::MAX_LOGO_KILOBYTES, 1024).' MB and try again.',
            'logo.image' => 'The logo must be a JPG, JPEG, PNG, GIF, BMP, or WebP image.',
            'logo.mimes' => 'The logo must be a JPG, JPEG, PNG, GIF, BMP, or WebP image.',
            'logo.max' => 'The logo must not be larger than '.intdiv(self::MAX_LOGO_KILOBYTES, 1024).' MB.',
        ]);

        $validated['academic_year'] = $validated['academic_year_start'].'-'.$validated['academic_year_end'];
        unset($validated['academic_year_start'], $validated['academic_year_end'], $validated['logo']);
        $validated['sms_enabled'] = $request->boolean('sms_enabled');

        $previousLogoPath = $settings->school_logo_path;
        $newLogoPath = null;

        $newLogo = $request->file('logo');

        if ($newLogo instanceof UploadedFile && $newLogo->isValid()) {
            try {
                $stored = $newLogo->store(self::LOGO_DIRECTORY, self::LOGO_DISK);
            } catch (Throwable $exception) {
                Log::error('School logo upload failed while writing to the public disk.', [
                    'disk' => self::LOGO_DISK,
                    'directory' => self::LOGO_DIRECTORY,
                    'exception' => $exception,
                ]);

                $stored = false;
            }

            if (! is_string($stored) || $stored === '') {
                return back()->withInput()->withErrors([
                    'logo' => 'The logo could not be saved to the public storage disk. Check that '
                        .storage_path('app/public').' is writable and try again.',
                ]);
            }

            $newLogoPath = $stored;
            $validated['school_logo_path'] = $stored;
        }

        $settings->update($validated);

        // Replacing a logo leaves the old file behind otherwise, slowly filling
        // the disk on a live server.
        if ($newLogoPath !== null && filled($previousLogoPath) && $previousLogoPath !== $newLogoPath) {
            try {
                Storage::disk(self::LOGO_DISK)->delete($previousLogoPath);
            } catch (Throwable $exception) {
                Log::warning('The previous school logo could not be deleted.', [
                    'path' => $previousLogoPath,
                    'exception' => $exception,
                ]);
            }
        }

        return back()->with(
            'success',
            $newLogoPath !== null ? 'Settings updated and the new logo was saved.' : 'Settings updated.'
        );
    }

    /**
     * Normalise <input type="time"> values to H:i before validation.
     *
     * Browsers submit "HH:MM:SS" whenever the rendered value contains seconds,
     * which is what the database stores. Empty strings become null so optional
     * fields never fail the H:i rule.
     */
    private function normalizeTime(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            $value = (string) $value;
        }

        $value = trim($value);

        return $value === '' ? null : HourMinute::normalize($value);
    }

    /**
     * PHP reports rejected uploads in $_FILES even when Symfony discards an
     * unusable entry (for example UPLOAD_ERR_NO_TMP_DIR). UPLOAD_ERR_NO_FILE
     * maps to null, so "no file chosen" is never treated as an error.
     */
    private function rawUploadError(): ?int
    {
        $error = $_FILES['logo']['error'] ?? null;

        return is_int($error) && $error !== UPLOAD_ERR_NO_FILE ? $error : null;
    }
}

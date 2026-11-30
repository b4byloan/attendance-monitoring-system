<?php

namespace App\Support;

/**
 * Detects server-level problems that stop the settings page from accepting or
 * displaying uploaded images. Surfacing these on the page replaces the old
 * behaviour where the form silently redirected and nothing was stored.
 */
final class UploadEnvironment
{
    /**
     * @return list<string>
     */
    public static function problems(
        ?string $temporaryDirectory = null,
        ?string $publicDiskPath = null,
        ?string $storageLinkPath = null,
    ): array {
        $temporaryDirectory ??= UploadErrorMessages::temporaryDirectory();
        $publicDiskPath ??= storage_path('app/public');
        $storageLinkPath ??= public_path('storage');

        $problems = [];

        if (! is_dir($temporaryDirectory) || ! is_writable($temporaryDirectory)) {
            $problems[] = 'PHP cannot receive uploads: its temporary directory ('.$temporaryDirectory.') is missing '
                .'or not writable. Set `upload_tmp_dir` in php.ini to a writable folder and restart PHP.';
        }

        if (! is_dir($publicDiskPath) || ! is_writable($publicDiskPath)) {
            $problems[] = 'Uploaded files cannot be saved: '.$publicDiskPath.' is missing or not writable.';
        }

        if (! file_exists($storageLinkPath)) {
            $problems[] = 'The public /storage link is missing, so uploaded images cannot be displayed. '
                .'Run `php artisan storage:link` on the server.';
        }

        return $problems;
    }

    public static function hasProblems(
        ?string $temporaryDirectory = null,
        ?string $publicDiskPath = null,
        ?string $storageLinkPath = null,
    ): bool {
        return self::problems($temporaryDirectory, $publicDiskPath, $storageLinkPath) !== [];
    }
}

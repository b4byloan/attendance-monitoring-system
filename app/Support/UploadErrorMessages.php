<?php

namespace App\Support;

/**
 * Turns PHP's `$_FILES` error codes into messages an administrator can act on.
 *
 * The default "the file failed to upload" wording hides problems such as an
 * unwritable temporary directory, which is a server configuration issue rather
 * than something the person choosing the image can fix. Uploads rejected by PHP
 * never reach Laravel as a usable file, so the controller reports these codes
 * before running the normal validation rules.
 */
final class UploadErrorMessages
{
    public static function for(int $code): ?string
    {
        return match ($code) {
            UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE => null,
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The logo is larger than the server accepts (upload limit: '
                .self::iniSize().'). Choose a smaller image and try again.',
            UPLOAD_ERR_PARTIAL => 'The logo was only partially uploaded (PHP upload error 3). Check your connection and try again.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server could not create a temporary file for the upload (PHP upload error 6). '
                .'PHP\'s temporary directory ('.self::temporaryDirectory().') is missing or not writable, so ask the server '
                .'administrator to point `upload_tmp_dir` at a writable folder.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded file to disk (PHP upload error 7). '
                .'Check that PHP\'s temporary directory ('.self::temporaryDirectory().') is writable.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the upload (PHP upload error 8). Contact the server administrator.',
            default => 'The logo could not be uploaded (PHP upload error '.$code.'). Try again or contact the server administrator.',
        };
    }

    /**
     * The directory PHP uses for incoming uploads, matching what php.ini exposes.
     */
    public static function temporaryDirectory(): string
    {
        $configured = trim((string) ini_get('upload_tmp_dir'));

        return $configured !== '' ? $configured : sys_get_temp_dir();
    }

    public static function iniSize(): string
    {
        return (string) ini_get('upload_max_filesize');
    }
}

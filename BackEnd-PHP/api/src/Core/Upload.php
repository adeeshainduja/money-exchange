<?php
declare(strict_types=1);

namespace App\Core;

final class Upload
{
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    /**
     * Validates and stores an uploaded file under storage/uploads/{folder}.
     * The extension comes from the detected MIME type, never from the client file name.
     *
     * @return array{path: string, name: string, size: int, mime: string}
     */
    public static function save(?array $file, string $folder, string $field, string $suffix = ''): array
    {
        if ($file === null) {
            throw new ApiException('FILE_REQUIRED', 'A file is required', 400, [$field => 'File is required']);
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new ApiException('VALIDATION_FAILED', 'Upload failed', 400, [$field => 'Upload error code ' . $file['error']]);
        }
        $max = Env::int('UPLOAD_MAX_BYTES', 5 * 1024 * 1024);
        if ($file['size'] > $max) {
            throw new ApiException('VALIDATION_FAILED', 'File too large', 400, [$field => 'Maximum size is ' . round($max / 1048576, 1) . ' MB']);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::TYPES[$mime])) {
            throw new ApiException('FILE_TYPE_NOT_ALLOWED', 'Only JPG, PNG, WEBP or PDF files are allowed', 400, [$field => 'Unsupported file type']);
        }

        $dir = API_ROOT . '/storage/uploads/' . $folder;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            throw new \RuntimeException("Cannot create upload directory $dir");
        }
        $name = date('YmdHisv') . $suffix . '-' . bin2hex(random_bytes(3)) . '.' . self::TYPES[$mime];
        $path = $dir . DIRECTORY_SEPARATOR . $name;
        if (!move_uploaded_file($file['tmp_name'], $path) && !@rename($file['tmp_name'], $path)) {
            throw new \RuntimeException('Cannot store uploaded file');
        }
        return ['path' => $path, 'name' => $name, 'size' => (int) $file['size'], 'mime' => $mime];
    }

    public static function discard(?string $path): void
    {
        if ($path && is_file($path)) {
            @unlink($path);
        }
    }
}

<?php

declare(strict_types=1);

/** Turns the canvas data URL sent by the browser into validated PNG bytes. */
final class Photo
{
    public const MAX_BYTES = 5 * 1024 * 1024;
    public const MAX_SIDE = 4000;

    public static function fromDataUrl(string $dataUrl): string
    {
        $prefix = 'data:image/png;base64,';
        if (!str_starts_with($dataUrl, $prefix)) {
            throw new InvalidArgumentException('Expected a PNG data URL.');
        }

        $bytes = base64_decode(substr($dataUrl, strlen($prefix)), true);
        if ($bytes === false || $bytes === '') {
            throw new InvalidArgumentException('The image is not valid base64.');
        }
        if (strlen($bytes) > self::MAX_BYTES) {
            throw new InvalidArgumentException('The image is larger than 5 MB.');
        }
        if (!str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            throw new InvalidArgumentException('The file is not a PNG.');
        }

        $size = @getimagesizefromstring($bytes);
        if ($size === false || $size[0] < 1 || $size[0] > self::MAX_SIDE || $size[1] > self::MAX_SIDE) {
            throw new InvalidArgumentException('The image dimensions are not valid.');
        }

        return $bytes;
    }

    /** Saves under a random name so file names cannot be guessed. Returns the file name. */
    public static function store(string $bytes, string $dir): string
    {
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Could not create the photo folder.');
        }
        $name = bin2hex(random_bytes(16)) . '.png';
        if (file_put_contents($dir . '/' . $name, $bytes) === false) {
            throw new RuntimeException('Could not save the photo.');
        }

        return $name;
    }
}

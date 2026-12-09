<?php

declare(strict_types=1);

// Dependency-free test runner: php tests/run.php
require __DIR__ . '/../src/Photo.php';

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? '  ok   ' : '  FAIL ') . $name . PHP_EOL;
    $failures += $ok ? 0 : 1;
}

function rejects(string $dataUrl): bool
{
    try {
        Photo::fromDataUrl($dataUrl);
        return false;
    } catch (InvalidArgumentException) {
        return true;
    }
}

// 1x1 transparent PNG
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

check('accepts a real PNG data URL', Photo::fromDataUrl('data:image/png;base64,' . base64_encode($png)) === $png);
check('rejects a JPEG data URL', rejects('data:image/jpeg;base64,' . base64_encode($png)));
check('rejects invalid base64', rejects('data:image/png;base64,***'));
check('rejects bytes that are not a PNG', rejects('data:image/png;base64,' . base64_encode('<?php echo 1;')));
check('rejects images over 5 MB', rejects('data:image/png;base64,' . base64_encode($png . str_repeat('0', Photo::MAX_BYTES))));

$dir = sys_get_temp_dir() . '/booth-test-' . bin2hex(random_bytes(4));
$name = Photo::store($png, $dir);
check('stores the photo under a random .png name', preg_match('/^[a-f0-9]{32}\.png$/', $name) === 1 && file_get_contents("$dir/$name") === $png);
unlink("$dir/$name");
rmdir($dir);

echo $failures ? "\n$failures test(s) failed\n" : "\nAll tests passed\n";
exit($failures ? 1 : 0);

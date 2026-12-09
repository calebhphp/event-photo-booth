<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

// The wall gets file names only. Names, emails and codes never leave the server here.
session_write_close();
header('Cache-Control: no-store');
json_out(200, ['photos' => booth()->wallPhotos(7)]);

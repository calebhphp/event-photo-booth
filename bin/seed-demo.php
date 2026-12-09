<?php

declare(strict_types=1);

// Fills the database with fictional guests and the illustrated sample photos in docs/demo-photos
// (drawn placeholders, no real people), using the set drawn for the current BOOTH_THEME. Usage: php bin/seed-demo.php
// The verdicts come from the real pipeline: DemoClient rules, a few staff decisions, a few left waiting.
require __DIR__ . '/../src/bootstrap.php';

$names = ['Juliana Prado', 'Rafael Monteiro', 'Camila Duarte', 'Bruno Teixeira', 'Helena Sato',
    'Julio Azevedo', 'Marina Lopes', 'Otávio Reis', 'Juliano Pires', 'Beatriz Nogueira', 'Caio Brandão', 'Lívia Moura', 'Renato Farias', 'Sofia Camargo'];
$files = glob(__DIR__ . '/../docs/demo-photos/' . $config['theme'] . '-*.png');
if (!$files) {
    exit("No sample photos in docs/demo-photos.\n");
}
if (db()->query('SELECT COUNT(*) FROM guests')->fetchColumn() > 0) {
    exit("The database already has guests. Point BOOTH_STORAGE to an empty folder first.\n");
}

$demo = new DemoClient();
foreach ($names as $i => $name) {
    $slug = strtolower(explode(' ', iconv('UTF-8', 'ASCII//TRANSLIT', $name))[0]);
    $id = booth()->registerGuest([
        'name' => $name, 'email' => $slug . '@exemplo.com', 'state' => ['SP', 'RJ', 'MG', 'PR'][$i % 4],
        'marketing' => $i % 3 === 0, 'wall' => $i !== 1, // one guest keeps the photo off the wall
    ]);
    $bytes = Photo::fromDataUrl('data:image/png;base64,' . base64_encode(file_get_contents($files[$i % count($files)])));
    if ($i === 10) {
        // A blank capture (covered lens), so the queue shows a photo the fixed rules turn down.
        $blank = imagecreatetruecolor(1280, 960);
        imagefill($blank, 0, 0, imagecolorallocate($blank, 24, 26, 32));
        ob_start();
        imagepng($blank);
        $bytes = ob_get_clean();
    }
    $photoId = booth()->addPhoto($id, Photo::store($bytes, $config['storage'] . '/photos'), $i % 4 === 1 ? 'photographer' : 'kiosk');
    booth()->markEmailed($photoId);

    if ($i >= 11) {
        continue; // still waiting for the team
    }
    booth()->applyVerdict($photoId, $demo->moderate($bytes));
    if ($i === 5) {
        booth()->decide($photoId, false); // staff took one off the wall
    }
}

echo count($names) . " fictional guests added.\n";

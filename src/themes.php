<?php

declare(strict_types=1);

// Each theme pairs a look (public/assets/booth.css, [data-theme=...]) with an SVG frame in public/frames/.
// To add one: copy an entry, draw a 1280x960 frame with a transparent window, add the CSS tokens.
// 'copy' replaces any key of src/lang/pt-BR.php, so each event speaks in its own voice.
return [
    'arena' => [
        'event'  => 'Arena Pop 2027',
        'short'  => 'Arena Pop 2027',
        'frame'  => '/frames/arena.svg',
        'secret' => '/frames/arena-secret.svg',
        'copy'   => [
            'attract.title' => 'Entre no quadrinho',
            'attract.lead'  => 'Faça a pose, a capa da Arena Pop entra na foto e ela chega no seu e‑mail. Leva menos de um minuto.',
            'cam.title'     => 'Faça a sua melhor pose',
            'review.title'  => 'Ficou épica?',
            'wall.title'    => 'Galeria da Arena',
            'snap.word'     => 'Clique!',
        ],
    ],
    'canhamo' => [
        'event'  => 'Expo Cânhamo Brasil 2027',
        'short'  => 'Expo Cânhamo 2027',
        'frame'  => '/frames/canhamo.svg',
        'secret' => '/frames/canhamo-secret.svg',
        'copy'   => [
            'attract.title' => 'Leve um retrato da feira',
            'attract.lead'  => 'Um retrato com a moldura da Expo Cânhamo Brasil, enviado para o seu e-mail em menos de um minuto.',
            'attract.privacy' => 'Feira de negócios para maiores de 18 anos. Usamos seu nome e e-mail só para enviar a foto.',
            'cam.title'     => 'Fique dentro da moldura',
            'review.title'  => 'Gostou do retrato?',
            'wall.title'    => 'Retratos da feira',
            'snap.word'     => '',
        ],
    ],
];

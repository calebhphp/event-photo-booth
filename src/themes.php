<?php

declare(strict_types=1);

// Each theme pairs a look (public/assets/booth.css, [data-theme=...]) with an SVG frame in public/frames/.
// To add one: copy an entry, draw a 1280x960 frame with a transparent window, add the CSS tokens.
return [
    'vertice' => [
        'event' => 'Congresso Vértice de Cardiologia 2027',
        'short' => 'Vértice 2027',
        'frame' => '/frames/vertice.svg',
        'place' => 'Estande 14, pavilhão azul',
    ],
    'arena' => [
        'event' => 'Arena Pop 2027',
        'short' => 'Arena Pop 2027',
        'frame' => '/frames/arena.svg',
        'place' => 'Estande 7, ao lado do palco principal',
    ],
];

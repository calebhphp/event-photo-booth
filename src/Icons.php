<?php

declare(strict_types=1);

/** One icon set for every screen: 24px grid, 2px round strokes, no fills. */
final class Icons
{
    private const PATHS = [
        'camera'     => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
        'camera-off' => '<path d="M9.5 5H15l2 3h3v9M17 19H4V8h2"/><path d="M9.6 10.6a3.5 3.5 0 0 0 4.8 4.8"/><path d="M3 3l18 18"/>',
        'check'      => '<path d="M4 12.5l5 5L20 6.5"/>',
        'x'          => '<path d="M6 6l12 12M18 6L6 18"/>',
        'retake'     => '<path d="M4 12a8 8 0 1 0 2.6-5.9"/><path d="M4 4v4.5h4.5"/>',
        'mail'       => '<path d="M3 6h18v12H3z"/><path d="M3 7l9 6.5L21 7"/>',
        'offline'    => '<path d="M2.5 9a14 14 0 0 1 4-2.6M10.5 5.1a14 14 0 0 1 11 3.9M6 12.5a9 9 0 0 1 3.5-2M14 10.3a9 9 0 0 1 4 2.2M9.5 16a4 4 0 0 1 5 0"/><path d="M12 19.5v.01M3 3l18 18"/>',
        'user'       => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>',
        'search'     => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l5 5"/>',
        'upload'     => '<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v4h16v-4"/>',
        'lock'       => '<path d="M5 11h14v10H5z"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'clock'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
        'shield'     => '<path d="M12 3l8 3v6c0 4.5-3.2 7.8-8 9-4.8-1.2-8-4.5-8-9V6z"/>',
        'wall'       => '<path d="M3 4h18v12H3z"/><path d="M8 20h8M12 16v4"/>',
        'arrow'      => '<path d="M4 12h16M14 6l6 6-6 6"/>',
        'alert'      => '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18v.01"/>',
    ];

    public static function svg(string $name, int $size = 28): string
    {
        return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
            . ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
            . self::PATHS[$name] . '</svg>';
    }
}

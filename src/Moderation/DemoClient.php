<?php

declare(strict_types=1);

/**
 * Offline stand-in for the AI check. It applies fixed rules to the file and never looks at the content,
 * so every reason it writes is labeled "modo demonstração (sem IA)".
 */
final class DemoClient implements AiClient
{
    public const LABEL = 'modo demonstração (sem IA)';

    public function moderate(string $pngBytes): Verdict
    {
        $size = @getimagesizefromstring($pngBytes);
        if ($size === false) {
            return $this->verdict(false, 'o arquivo não abriu como imagem');
        }
        [$width, $height] = $size;
        if ($width < 640 || $height < 480) {
            return $this->verdict(false, "imagem pequena demais para o telão ({$width}x{$height})");
        }
        if (abs($width / $height - 4 / 3) > 0.02) {
            return $this->verdict(false, 'proporção diferente da moldura 4:3');
        }
        // A flat image (lens covered, blank capture) compresses to almost nothing.
        if (strlen($pngBytes) / ($width * $height) < 0.008) {
            return $this->verdict(false, 'imagem quase vazia, parece uma captura em branco');
        }

        return $this->verdict(true, 'tamanho e proporção dentro do esperado; o conteúdo não foi analisado');
    }

    private function verdict(bool $approve, string $reason): Verdict
    {
        return Verdict::decided($approve, self::LABEL . ': ' . $reason, 'demo');
    }
}

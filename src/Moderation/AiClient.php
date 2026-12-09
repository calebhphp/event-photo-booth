<?php

declare(strict_types=1);

interface AiClient
{
    /** Checks one framed PNG before it can appear on the public wall. Receives the image only. */
    public function moderate(string $pngBytes): Verdict;
}

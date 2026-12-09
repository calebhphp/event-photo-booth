<?php

declare(strict_types=1);

/** Result of the automated wall check. "pending" means a person on the team must decide. */
final class Verdict
{
    private function __construct(
        public readonly string $status, // approved | rejected | pending
        public readonly string $by,     // claude | demo
        public readonly string $reason,
    ) {
    }

    public static function decided(bool $approve, string $reason, string $by): self
    {
        return new self($approve ? 'approved' : 'rejected', $by, $reason);
    }

    public static function pending(string $reason, string $by): self
    {
        return new self('pending', $by, $reason);
    }
}

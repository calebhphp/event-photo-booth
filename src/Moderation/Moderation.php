<?php

declare(strict_types=1);

final class Moderation
{
    /**
     * off (default): every wall photo waits for a person.
     * demo: fixed offline rules, labeled as such.
     * claude: only when the SDK is installed and ANTHROPIC_API_KEY is set; otherwise it behaves as off.
     */
    public static function mode(array $config): string
    {
        return match ($config['ai'] ?? 'off') {
            'demo'   => 'demo',
            'claude' => ClaudeClient::available() ? 'claude' : 'off',
            default  => 'off',
        };
    }

    public static function client(array $config): ?AiClient
    {
        return match (self::mode($config)) {
            'demo'   => new DemoClient(),
            'claude' => new ClaudeClient($config['ai_model']),
            default  => null,
        };
    }

    /** Never throws: any failure leaves the photo pending for a person. Returns null when the check is off. */
    public static function review(?AiClient $client, string $pngBytes): ?Verdict
    {
        if ($client === null) {
            return null;
        }
        try {
            return $client->moderate($pngBytes);
        } catch (Throwable $e) {
            error_log('Wall check failed: ' . $e->getMessage());

            return Verdict::pending('A verificação automática falhou. Aguardando revisão da equipe.', $client instanceof DemoClient ? 'demo' : 'claude');
        }
    }
}

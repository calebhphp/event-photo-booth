<?php

declare(strict_types=1);

/**
 * Wall check through the official Anthropic PHP SDK (composer package anthropic-ai/sdk).
 * The model gets the framed photo and nothing else: no name, email or code.
 */
final class ClaudeClient implements AiClient
{
    private const SYSTEM = 'You review photos from an event photo booth before they are shown on a public screen '
        . 'in the booth. Approve ordinary photos of people posing. Do not approve nudity or sexual content, '
        . 'obscene gestures, violence, hateful symbols, visible offensive text, or an image with no person in it. '
        . 'Do not identify anyone. Write the reason in Brazilian Portuguese, in one short sentence.';

    /** @param object|null $messages anything with create(...); defaults to (new \Anthropic\Client())->messages */
    public function __construct(private string $model, private ?object $messages = null)
    {
    }

    public static function available(): bool
    {
        return class_exists(\Anthropic\Client::class) && (string) getenv('ANTHROPIC_API_KEY') !== '';
    }

    public function moderate(string $pngBytes): Verdict
    {
        try {
            $this->messages ??= (new \Anthropic\Client())->messages;
            $message = $this->messages->create(
                model: $this->model,
                maxTokens: 16000,
                system: self::SYSTEM,
                messages: [['role' => 'user', 'content' => [
                    ['type' => 'image', 'source' => ['type' => 'base64', 'mediaType' => 'image/png', 'data' => base64_encode($pngBytes)]],
                    ['type' => 'text', 'text' => 'Can this photo be shown on the public wall of the booth?'],
                ]]],
                outputConfig: ['format' => ['type' => 'json_schema', 'schema' => [
                    'type' => 'object',
                    'properties' => ['approve' => ['type' => 'boolean'], 'reason' => ['type' => 'string']],
                    'required' => ['approve', 'reason'],
                    'additionalProperties' => false,
                ]]],
            );
        } catch (\Anthropic\Core\Exceptions\APIStatusException $e) {
            error_log('Wall check failed: ' . $e->getMessage());

            return Verdict::pending('A verificação automática falhou. Aguardando revisão da equipe.', 'claude');
        }

        if ($message->stopReason === 'refusal') {
            return Verdict::pending('A IA não avaliou esta foto. Aguardando revisão da equipe.', 'claude');
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $data = json_decode($block->text, true);
                if (is_array($data) && is_bool($data['approve'] ?? null) && is_string($data['reason'] ?? null)) {
                    return Verdict::decided($data['approve'], mb_substr($data['reason'], 0, 300), 'claude');
                }
                break;
            }
        }

        return Verdict::pending('A resposta da IA veio incompleta. Aguardando revisão da equipe.', 'claude');
    }
}

<?php

namespace AskerAkbar\GptTrixEditor\Ai;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;

final class EditorAgent implements Agent, HasProviderOptions
{
    use Promptable;

    public function __construct(
        private readonly string $instructions,
        private readonly int $maxTokens,
        private readonly ?string $openAiModel,
    ) {}

    public function instructions(): string
    {
        return $this->instructions;
    }

    public function maxTokens(): int
    {
        return $this->maxTokens;
    }

    public function providerOptions(Lab|string $provider): array
    {
        if ($this->openAiModel === null || ($provider !== Lab::OpenAI && $provider !== Lab::OpenAI->value)) {
            return [];
        }

        $options = ['store' => false];

        if ($this->openAiModel === 'gpt-6-luna') {
            $options['reasoning'] = ['effort' => 'none'];
        }

        return $options;
    }
}

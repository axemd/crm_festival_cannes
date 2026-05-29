<?php

namespace App\Application\Chatbot\DTO;

use App\Domain\Chatbot\Intent\IntentEnum;

final class ChatResponse
{
    public const TYPE_SUCCESS = 'success';
    public const TYPE_CLARIFICATION = 'clarification';
    public const TYPE_NO_RESULT = 'no_result';
    public const TYPE_AMBIGUOUS = 'ambiguous';
    public const TYPE_ERROR = 'error';
    public const TYPE_HELP = 'help';

    public function __construct(
        public readonly string $type,
        public readonly string $message,
        public readonly array $data = [],
        public readonly ?IntentEnum $detectedIntent = null,
        public readonly ?ExtractedParameters $parameters = null,
        public readonly array $metadata = [],
    ) {
    }

    public static function success(string $message, array $results = [], ?IntentEnum $intent = null): self
    {
        return new self(
            type: self::TYPE_SUCCESS,
            message: $message,
            data: ['results' => $results],
            detectedIntent: $intent
        );
    }

    public static function clarification(string $message, array $missingParams, ?IntentEnum $intent = null): self
    {
        return new self(
            type: self::TYPE_CLARIFICATION,
            message: $message,
            data: ['missing_parameters' => $missingParams],
            detectedIntent: $intent
        );
    }

    public static function noResult(string $message, ?IntentEnum $intent = null): self
    {
        return new self(
            type: self::TYPE_NO_RESULT,
            message: $message,
            detectedIntent: $intent
        );
    }

    public static function ambiguous(string $message, array $candidates = []): self
    {
        return new self(
            type: self::TYPE_AMBIGUOUS,
            message: $message,
            data: ['candidates' => array_map(fn($c) => $c->toArray(), $candidates)]
        );
    }

    public static function error(string $message): self
    {
        return new self(
            type: self::TYPE_ERROR,
            message: $message
        );
    }

    public static function help(string $message, array $commands = []): self
    {
        return new self(
            type: self::TYPE_HELP,
            message: $message,
            data: ['commands' => $commands],
            detectedIntent: IntentEnum::HELP
        );
    }

    public function isSuccess(): bool
    {
        return self::TYPE_SUCCESS === $this->type;
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'message' => $this->message,
            'data' => $this->data,
            'intent' => $this->detectedIntent?->value,
            'parameters' => $this->parameters?->toArray(),
            'metadata' => $this->metadata,
        ];
    }
}

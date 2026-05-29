<?php

namespace App\Application\Chatbot\Handler;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\DTO\ExtractedParameters;
use App\Domain\Chatbot\Intent\IntentEnum;

interface IntentHandlerInterface
{
    public function getIntent(): IntentEnum;

    public function getMissingParameters(ExtractedParameters $params): array;

    public function handle(ExtractedParameters $params): ChatResponse;
}

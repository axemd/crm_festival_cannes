<?php

namespace App\Application\Chatbot\Service;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\DTO\ExtractedParameters;
use App\Application\Chatbot\Handler\IntentHandlerInterface;
use App\Domain\Chatbot\Intent\IntentEnum;
use Psr\Log\LoggerInterface;

class IntentRouter
{
    public function __construct(
        private readonly iterable $handlers,
        private readonly ResponseBuilder $responseBuilder,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function route(
        IntentDetectionResult $detectionResult,
        ExtractedParameters $parameters,
    ): ChatResponse {
        if ($detectionResult->isAmbiguous) {
            return $this->responseBuilder->buildAmbiguousResponse($detectionResult->candidates);
        }

        if ($detectionResult->isUnknown()) {
            return $this->responseBuilder->buildUnknownResponse();
        }

        $handler = $this->getHandler($detectionResult->intent);

        if (null === $handler) {
            $this->logger?->warning('[Chatbot] Aucun handler pour intent', [
                'intent' => $detectionResult->intent->value,
                'confidence' => $detectionResult->confidence,
                'reason' => $detectionResult->reason,
            ]);

            return $this->responseBuilder->buildError(
                "Aucun handler configuré pour l'intent: " . $detectionResult->intent->value
            );
        }

        $missingParams = $handler->getMissingParameters($parameters);

        if (!empty($missingParams)) {
            return $this->responseBuilder->buildClarificationRequest(
                $missingParams,
                $detectionResult->intent
            );
        }

        try {
            $this->logger?->debug('[Chatbot] Execution handler intent', [
                'intent' => $detectionResult->intent->value,
                'handler' => $handler::class,
                'parameters' => $parameters->toArray(),
                'confidence' => $detectionResult->confidence,
            ]);

            $response = $handler->handle($parameters);

            return new ChatResponse(
                type: $response->type,
                message: $response->message,
                data: $response->data,
                detectedIntent: $detectionResult->intent,
                parameters: $parameters,
                metadata: array_merge($response->metadata, [
                    'confidence' => $detectionResult->confidence,
                    'detection_reason' => $detectionResult->reason,
                ])
            );
        } catch (\Throwable $e) {
            $this->logger?->error('[Chatbot] Erreur pendant execution handler', [
                'intent' => $detectionResult->intent->value,
                'handler' => $handler::class,
                'parameters' => $parameters->toArray(),
                'error_class' => $e::class,
                'error_message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->responseBuilder->buildError(
                'Erreur lors du traitement de votre demande.'
            );
        }
    }

    private function getHandler(IntentEnum $intent): ?IntentHandlerInterface
    {
        foreach ($this->handlers as $handler) {
            if ($handler->getIntent() === $intent) {
                return $handler;
            }
        }

        return null;
    }
}

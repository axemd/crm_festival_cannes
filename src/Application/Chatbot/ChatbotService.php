<?php

namespace App\Application\Chatbot;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\Service\IntentDetector;
use App\Application\Chatbot\Service\IntentRouter;
use App\Application\Chatbot\Service\ParameterExtractor;
use App\Application\Chatbot\Service\ContextBuilder;
use App\Application\Chatbot\Service\IntentDetectionResult;
use App\Domain\Chatbot\Intent\IntentEnum;
use Psr\Log\LoggerInterface;

class ChatbotService
{
    public function __construct(
        private readonly ParameterExtractor $parameterExtractor,
        private readonly IntentDetector $intentDetector,
        private readonly IntentRouter $router,
        private readonly LoggerInterface $logger,
        private readonly ContextBuilder $contextBuilder,
    ) {
    }

    public function process(string $userMessage, array $history = []): ChatResponse
    {
        $startTime = microtime(true);

        $userMessage = trim($userMessage);

        if (empty($userMessage)) {
            return ChatResponse::error('Veuillez entrer une question.');
        }

        if (mb_strlen($userMessage) > 500) {
            return ChatResponse::error('Votre message est trop long (max 500 caractères).');
        }

        $parameters = $this->parameterExtractor->extract($userMessage, $history);
        $parameters = $parameters->withRawValue('original_text', $userMessage);

        $this->log('debug', 'Paramètres extraits', [
            'input' => $userMessage,
            'parameters' => $parameters->toArray(),
        ]);

        $detectionResult = $this->intentDetector->detect($userMessage);

        $this->log('debug', 'Intent détecté', [
            'result' => $detectionResult->toArray(),
        ]);

        $response = null;

        if ($detectionResult->isConfident()) {
            $response = $this->router->route($detectionResult, $parameters);
        } else {
            $forcedIntent = null;
            $forcedReason = '';

            if ($parameters->film) {
                $forcedIntent = IntentEnum::SEARCH_PROJECTION_BY_FILM;
                $forcedReason = 'Forcé par présence paramètre film (contexte)';
            } elseif ($parameters->location) {
                $forcedIntent = IntentEnum::SEARCH_PROJECTION_BY_LOCATION;
                $forcedReason = 'Forcé par présence paramètre location (contexte)';
            } elseif ($parameters->time || $parameters->timeStart || $parameters->timeEnd || $parameters->timeContext) {
                $forcedIntent = IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT;
                $forcedReason = 'Forcé par présence paramètre horaire (contexte)';
            }

            if ($forcedIntent) {
                $detectionResult = new IntentDetectionResult(
                    intent: $forcedIntent,
                    confidence: 1.0,
                    isAmbiguous: false,
                    reason: $forcedReason,
                    candidates: [],
                    allScores: []
                );

                $this->log('info', 'Intent forcé par contexte', ['intent' => $forcedIntent->value, 'reason' => $forcedReason]);
                $response = $this->router->route($detectionResult, $parameters);
            } else {
                $this->log('info', 'Intent non détecté (pas de fallback)', ['input' => $userMessage]);

                $response = ChatResponse::success(
                    "Je ne suis pas programmé pour répondre à ce genre de question (hors périmètre cinéma). \nConsultez l'aide pour voir ce que je peux faire ! 🎬",
                    ['type' => 'not_programmed']
                );
            }
        }

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        $this->log('info', 'Requête chatbot traitée', [
            'input' => $userMessage,
            'intent' => $detectionResult->intent?->value ?? 'unknown',
            'response_type' => $response->type,
            'duration_ms' => $duration,
        ]);

        return $response;
    }

    public function debug(string $userMessage): array
    {
        $userMessage = trim($userMessage);

        $parameters = $this->parameterExtractor->extract($userMessage);
        $detectionResult = $this->intentDetector->detect($userMessage);
        $ragContext = $this->contextBuilder->buildGlobalContext();

        // Détecter la méthode de classification utilisée à partir de la raison
        $classificationMethod = 'unknown';
        if (str_contains($detectionResult->reason, 'sémantique') || str_contains($detectionResult->reason, 'semantique')) {
            $classificationMethod = 'semantic';
        } elseif (str_contains($detectionResult->reason, 'regex')) {
            $classificationMethod = 'regex_fallback';
        } elseif (str_contains($detectionResult->reason, 'vide')) {
            $classificationMethod = 'none';
        }

        $allScores = array_map(
            fn ($score) => $score->toArray(),
            $detectionResult->allScores
        );

        $typedSignals = [];
        foreach ($detectionResult->allScores as $score) {
            foreach ($score->matchedKeywords as $keyword) {
                $typedSignals[] = [
                    'value' => (string) $keyword,
                    'type' => 'keyword',
                    'intent' => $score->intent->value,
                    'score' => round($score->score, 4),
                ];
            }

            foreach ($score->matchedPatterns as $pattern) {
                $typedSignals[] = [
                    'value' => (string) $pattern,
                    'type' => 'pattern',
                    'intent' => $score->intent->value,
                    'score' => round($score->score, 4),
                ];
            }
        }

        $raw = $parameters->rawValues;
        foreach (($raw['ner_entities'] ?? []) as $entity) {
            $typedSignals[] = [
                'value' => (string) ($entity['text'] ?? ''),
                'type' => 'entity',
                'entity_label' => (string) ($entity['label'] ?? 'UNKNOWN'),
                'source' => (string) ($entity['source'] ?? 'ner'),
            ];
        }

        return [
            'input' => $userMessage,
            'parameters' => $parameters->toArray(),
            'detection' => $detectionResult->toArray(),
            'classification_method' => $classificationMethod,
            'rag_context' => $ragContext,
            'selected_intent' => $detectionResult->intent?->value,
            'confidence' => round($detectionResult->confidence, 4),
            'is_ambiguous' => $detectionResult->isAmbiguous,
            'reason' => $detectionResult->reason,
            'all_scores' => $allScores,
            'top3_intents' => array_map(
                fn ($score) => [
                    'intent' => $score->intent->value,
                    'score' => round($score->score, 4),
                ],
                \array_slice($detectionResult->allScores, 0, 3)
            ),
            'typed_signals' => $typedSignals,
            'metadata' => [
                'ner_used' => (bool) ($raw['ner_used'] ?? false),
                'gazetteer_sync_triggered' => (bool) ($raw['gazetteer_sync_triggered'] ?? false),
                'raw_keys' => array_keys($raw),
            ],
        ];
    }

    private function log(string $level, string $message, array $context = []): void
    {
        $this->logger->log($level, "[Chatbot] {$message}", $context);
    }
}

<?php

namespace App\Application\Chatbot\Service;

use App\Domain\Chatbot\Intent\IntentEnum;
use App\Domain\Chatbot\Intent\IntentPatterns;
use Psr\Log\LoggerInterface;

/**
 * Détecteur d'intent principal du chatbot.
 *
 * Stratégie à deux niveaux :
 *  1. Classification sémantique (embeddings + centroids + cosine similarity)
 *  2. Fallback regex/keyword si le classifieur sémantique est indisponible
 *     ou si le score sémantique est trop bas.
 */
class IntentDetector
{
    public function __construct(
        private readonly IntentScorer $scorer,
        private readonly ?SemanticIntentClassifier $semanticClassifier = null,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function detect(string $text): IntentDetectionResult
    {
        $normalizedText = $this->normalize($text);

        if (empty(trim($normalizedText))) {
            return new IntentDetectionResult(
                intent: IntentEnum::UNKNOWN,
                confidence: 0.0,
                isAmbiguous: false,
                reason: 'Texte vide'
            );
        }

        // ── 1. Tentative de classification sémantique ──
        if (null !== $this->semanticClassifier) {
            try {
                $result = $this->semanticClassifier->classify($normalizedText);

                $this->logger?->debug('[Chatbot] Classification sémantique effectuée', [
                    'intent' => $result->intent?->value,
                    'confidence' => round($result->confidence, 4),
                    'ambiguous' => $result->isAmbiguous,
                    'reason' => $result->reason,
                ]);

                // Résultat concluant (intent trouvé ou ambiguïté claire)
                if ($result->isSuccessful() || $result->isAmbiguous) {
                    return $result;
                }

                // Score trop bas : on tente le fallback regex
                $this->logger?->debug('[Chatbot] Score sémantique insuffisant, tentative fallback regex');
            } catch (\Exception $e) {
                $this->logger?->warning('[Chatbot] Classifieur sémantique indisponible, fallback regex', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // ── 2. Fallback : détection par regex + keywords ──
        return $this->detectWithRegex($normalizedText);
    }

    /**
     * Détection par regex/keyword (ancien système, conservé en fallback).
     */
    private function detectWithRegex(string $text): IntentDetectionResult
    {
        $scores = $this->scorer->scoreAll($text);

        if (empty($scores)) {
            return new IntentDetectionResult(
                intent: IntentEnum::UNKNOWN,
                confidence: 0.0,
                isAmbiguous: false,
                reason: 'Aucun intent scoré (fallback regex)'
            );
        }

        $thresholds = IntentPatterns::getThresholds();
        $bestScore = $scores[0];
        $secondScore = $scores[1] ?? null;

        // Score insuffisant
        if ($bestScore->score < $thresholds['minimum_score']) {
            return new IntentDetectionResult(
                intent: IntentEnum::UNKNOWN,
                confidence: $bestScore->score,
                isAmbiguous: false,
                reason: sprintf(
                    'Score regex insuffisant (%.2f < %.2f)',
                    $bestScore->score,
                    $thresholds['minimum_score']
                ),
                allScores: $scores
            );
        }

        // Ambiguïté
        if (null !== $secondScore) {
            $gap = $bestScore->score - $secondScore->score;

            if ($gap < $thresholds['ambiguity_gap'] && $secondScore->score >= $thresholds['minimum_score']) {
                $isAmbiguous = true;
                $reason = sprintf(
                    'Ambiguïté regex entre %s (%.2f) et %s (%.2f) — écart: %.2f < %.2f',
                    $bestScore->intent->value,
                    $bestScore->score,
                    $secondScore->intent->value,
                    $secondScore->score,
                    $gap,
                    $thresholds['ambiguity_gap']
                );

                // Désambiguïsation par regex match
                if (($bestScore->breakdown['regex'] ?? 0) > 0 && 0.0 === ($secondScore->breakdown['regex'] ?? 0.0)) {
                    return new IntentDetectionResult(
                        intent: $bestScore->intent,
                        confidence: $bestScore->score,
                        isAmbiguous: false,
                        reason: sprintf(
                            'Intent regex: %s (score: %.2f) — ambiguïté levée par match regex',
                            $bestScore->intent->value,
                            $bestScore->score
                        ),
                        selectedScore: $bestScore,
                        allScores: $scores
                    );
                }

                return new IntentDetectionResult(
                    intent: null,
                    confidence: $bestScore->score,
                    isAmbiguous: $isAmbiguous,
                    reason: $reason,
                    candidates: [$bestScore, $secondScore],
                    allScores: $scores
                );
            }
        }

        // Résultat clair
        return new IntentDetectionResult(
            intent: $bestScore->intent,
            confidence: $bestScore->score,
            isAmbiguous: false,
            reason: sprintf(
                'Intent regex: %s (score: %.2f, patterns: %d, keywords: %d)',
                $bestScore->intent->value,
                $bestScore->score,
                \count($bestScore->matchedPatterns),
                \count($bestScore->matchedKeywords)
            ),
            selectedScore: $bestScore,
            allScores: $scores
        );
    }

    private function normalize(string $text): string
    {
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }
}

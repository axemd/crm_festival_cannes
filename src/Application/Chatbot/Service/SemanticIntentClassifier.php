<?php

namespace App\Application\Chatbot\Service;

use App\Application\Chatbot\DTO\IntentScore;
use App\Domain\Chatbot\Intent\IntentEnum;
use Psr\Log\LoggerInterface;

/**
 * Classifieur d'intents base sur les embeddings semantiques.
 *
 * Principe :
 *  1. Charge les exemples d'intents depuis config/chatbot/intent_examples.json.
 *  2. Compare le prompt a chaque exemple via cosine similarity.
 *  3. Prend le top-K global des exemples les plus proches.
 *  4. Agrege les similarites par intent (vote pondere = somme des scores).
 *  5. Ajuste legerement avec des regles lexicales (heure, salle, film...).
 *  6. Retourne UNKNOWN si la confiance est insuffisante.
 */
class SemanticIntentClassifier
{
    /** @var array<int, array{intent: IntentEnum, text: string, embedding: float[]}>|null */
    private ?array $embeddedExamples = null;

    private ?int $examplesMtime = null;

    private const DEFAULT_CONFIDENCE_THRESHOLD = 0.45;
    private const DEFAULT_AMBIGUITY_GAP = 0.05;
    private const DEFAULT_TOP_K = 3;

    public function __construct(
        private readonly EmbeddingClient $embeddingClient,
        private readonly string $examplesPath,
        private readonly float $confidenceThreshold = self::DEFAULT_CONFIDENCE_THRESHOLD,
        private readonly float $ambiguityGap = self::DEFAULT_AMBIGUITY_GAP,
        private readonly int $topK = self::DEFAULT_TOP_K,
        private readonly array $ruleBoosts = [],
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Classe un texte utilisateur en déterminant l'intent le plus probable.
     *
     * @throws EmbeddingServiceException si le serveur d'embeddings est indisponible
     */
    public function classify(string $text): IntentDetectionResult
    {
        $examples = $this->loadEmbeddedExamples();

        if (empty($examples)) {
            throw new \RuntimeException(
                'Aucun exemple charge. Verifiez config/chatbot/intent_examples.json.'
            );
        }

        $queryEmbedding = $this->embeddingClient->getEmbedding($text);

        $exampleScores = [];
        foreach ($examples as $example) {
            $exampleScores[] = [
                'intent' => $example['intent'],
                'text' => $example['text'],
                'score' => $this->cosineSimilarity($queryEmbedding, $example['embedding']),
            ];
        }

        usort($exampleScores, static fn (array $a, array $b) => $b['score'] <=> $a['score']);

        $topK = max(1, min($this->topK, \count($exampleScores)));
        $topMatches = \array_slice($exampleScores, 0, $topK);

        $scoresByIntent = [];
        $sumTopScores = max(1e-8, array_sum(array_map(static fn (array $m) => $m['score'], $topMatches)));

        foreach ($topMatches as $match) {
            /** @var IntentEnum $intent */
            $intent = $match['intent'];
            $intentKey = $intent->value;

            if (!isset($scoresByIntent[$intentKey])) {
                $scoresByIntent[$intentKey] = [
                    'intent' => $intent,
                    'sum' => 0.0,
                    'max' => 0.0,
                    'hits' => 0,
                    'examples' => [],
                ];
            }

            $scoresByIntent[$intentKey]['sum'] += $match['score'];
            $scoresByIntent[$intentKey]['max'] = max($scoresByIntent[$intentKey]['max'], $match['score']);
            ++$scoresByIntent[$intentKey]['hits'];
            $scoresByIntent[$intentKey]['examples'][] = [
                'text' => $match['text'],
                'score' => round($match['score'], 4),
            ];
        }

        $ruleAdjustments = $this->computeRuleAdjustments($text);

        $scores = [];
        foreach ($scoresByIntent as $intentKey => $data) {
            $voteShare = $data['sum'] / $sumTopScores;
            $baseScore = (0.7 * $voteShare) + (0.3 * $data['max']);
            $ruleBoost = $ruleAdjustments[$intentKey] ?? 0.0;
            $final = max(0.0, min(1.0, $baseScore + $ruleBoost));

            $scores[] = new IntentScore(
                intent: $data['intent'],
                score: $final,
                breakdown: [
                    'semantic_vote_sum' => round($data['sum'], 6),
                    'semantic_vote_share' => round($voteShare, 6),
                    'semantic_top_example' => round($data['max'], 6),
                    'semantic_rule_boost' => round($ruleBoost, 6),
                    'semantic' => round($final, 6),
                ],
                matchedPatterns: [],
                matchedKeywords: array_map(static fn (array $e) => $e['text'], $data['examples']),
            );
        }

        usort($scores, static fn (IntentScore $a, IntentScore $b) => $b->score <=> $a->score);

        $this->logger?->debug('[Chatbot][Semantic] Scores calculés', [
            'input' => mb_substr($text, 0, 80),
            'top3' => array_map(
                static fn (IntentScore $s) => sprintf('%s=%.4f', $s->intent->value, $s->score),
                \array_slice($scores, 0, 3)
            ),
            'topk_examples' => $topMatches,
        ]);

        if (empty($scores)) {
            return new IntentDetectionResult(
                intent: IntentEnum::UNKNOWN,
                confidence: 0.0,
                isAmbiguous: false,
                reason: 'Aucun intent disponible (exemples vides)',
                allScores: [],
            );
        }

        $bestScore = $scores[0];
        $secondScore = $scores[1] ?? null;

        // Score sous le seuil → UNKNOWN
        if ($bestScore->score < $this->confidenceThreshold) {
            return new IntentDetectionResult(
                intent: IntentEnum::UNKNOWN,
                confidence: $bestScore->score,
                isAmbiguous: false,
                reason: sprintf(
                    'Score semantique insuffisant (%.4f < %.2f). Meilleur : %s',
                    $bestScore->score,
                    $this->confidenceThreshold,
                    $bestScore->intent->value
                ),
                allScores: $scores,
            );
        }

        // Détection d'ambiguïté
        if (null !== $secondScore) {
            $gap = $bestScore->score - $secondScore->score;
            if ($gap < $this->ambiguityGap && $secondScore->score >= $this->confidenceThreshold) {
                return new IntentDetectionResult(
                    intent: null,
                    confidence: $bestScore->score,
                    isAmbiguous: true,
                    reason: sprintf(
                        'Ambiguite semantique entre %s (%.4f) et %s (%.4f) - ecart %.4f < %.2f',
                        $bestScore->intent->value,
                        $bestScore->score,
                        $secondScore->intent->value,
                        $secondScore->score,
                        $gap,
                        $this->ambiguityGap
                    ),
                    candidates: [$bestScore, $secondScore],
                    allScores: $scores,
                );
            }
        }

        // Classification réussie
        return new IntentDetectionResult(
            intent: $bestScore->intent,
            confidence: $bestScore->score,
            isAmbiguous: false,
            reason: sprintf(
                'Intent semantique (top-k vote) : %s (score: %.4f)',
                $bestScore->intent->value,
                $bestScore->score
            ),
            selectedScore: $bestScore,
            allScores: $scores,
        );
    }

    /**
     * Verifie que le classifieur est operationnel (exemples + serveur).
     */
    public function isAvailable(): bool
    {
        if (!file_exists($this->examplesPath)) {
            return false;
        }

        return $this->embeddingClient->isAvailable();
    }

    // ----------------------------------------------------------------
    // Méthodes internes
    // ----------------------------------------------------------------

    /**
     * Charge et embedde les exemples depuis le JSON (avec cache memoire).
     *
     * @return array<int, array{intent: IntentEnum, text: string, embedding: float[]}>
     */
    private function loadEmbeddedExamples(): array
    {
        $mtime = @filemtime($this->examplesPath);
        if (null !== $this->embeddedExamples && false !== $mtime && $this->examplesMtime === $mtime) {
            return $this->embeddedExamples;
        }

        if (!file_exists($this->examplesPath)) {
            $this->logger?->warning('[Chatbot][Semantic] Fichier intent_examples introuvable', [
                'path' => $this->examplesPath,
            ]);

            return [];
        }

        $content = file_get_contents($this->examplesPath);

        if (false === $content) {
            return [];
        }

        $data = json_decode($content, true);

        if (!\is_array($data)) {
            $this->logger?->warning('[Chatbot][Semantic] Format de fichier intent_examples invalide');

            return [];
        }

        $flatExamples = [];
        foreach ($data as $intentValue => $phrases) {
            $intent = IntentEnum::tryFrom((string) $intentValue);
            if (null === $intent || IntentEnum::UNKNOWN === $intent || !\is_array($phrases)) {
                continue;
            }

            foreach ($phrases as $phrase) {
                $phrase = trim((string) $phrase);
                if ('' !== $phrase) {
                    $flatExamples[] = ['intent' => $intent, 'text' => $phrase];
                }
            }
        }

        if (empty($flatExamples)) {
            return [];
        }

        $embeddings = $this->embeddingClient->getEmbeddings(array_map(static fn (array $e) => $e['text'], $flatExamples));

        $embedded = [];
        foreach ($flatExamples as $i => $example) {
            $embedded[] = [
                'intent' => $example['intent'],
                'text' => $example['text'],
                'embedding' => $embeddings[$i] ?? [],
            ];
        }

        $this->embeddedExamples = $embedded;
        $this->examplesMtime = false === $mtime ? null : $mtime;

        $this->logger?->info('[Chatbot][Semantic] Exemples embeddes charges', [
            'intents_count' => \count(array_unique(array_map(static fn (array $e) => $e['intent']->value, $embedded))),
            'examples_count' => \count($embedded),
            'top_k' => $this->topK,
        ]);

        return $embedded;
    }

    /**
     * @return array<string, float>
     */
    private function computeRuleAdjustments(string $text): array
    {
        $text = mb_strtolower($text);
        $adjustments = [];

        $hasTime = (bool) preg_match('/\b\d{1,2}[h:]\d{0,2}\b|\bce\s+soir\b|\bce\s+matin\b|\bapr[eè]s-midi\b/iu', $text);
        $hasLocation = (bool) preg_match('/\bsalle\b|\bdans\s+la\s+salle\b|\blumiere\b|\bdebussy\b|\bbazin\b/iu', $text);
        $hasFilm = (bool) preg_match('/\bfilm\b|\bo[uù]\s+passe\b|\bquand\s+passe\b|\bs[ée]ances?\s+de\b/iu', $text);
        $hasCount = (bool) preg_match('/\bcombien\b|\bnombre\b|\btotal\b/iu', $text);
        $hasCurrent = (bool) preg_match('/\bmaintenant\b|\ben\s+ce\s+moment\b|\bactuellement\b/iu', $text);
        $hasNext = (bool) preg_match('/\bprochaine?\b|\bensuite\b|\bapr[eè]s\b|\bbient[oô]t\b/iu', $text);
        $hasOrientation = (bool) preg_match('/\bo[uù]\s+(?:aller|se\s+trouve)\b|\bdirection\b|\bitin[eé]raire\b|\bchemin\b/iu', $text);
        $hasProgram = (bool) preg_match('/\bprogramme\b|\bplanning\b|\bjourn[ée]e\b|\baujourd\'hui\b|\bdemain\b/iu', $text);
        $hasHelp = (bool) preg_match('/\baide\b|\bhelp\b|\bcomment\s+(?:ca\s+)?marche\b|\bque\s+puis-je\b/iu', $text);

        if ($hasTime) {
            $adjustments[IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT->value] = $this->getRuleBoost(IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT);
        }
        if ($hasLocation) {
            $adjustments[IntentEnum::SEARCH_PROJECTION_BY_LOCATION->value] = $this->getRuleBoost(IntentEnum::SEARCH_PROJECTION_BY_LOCATION);
        }
        if ($hasFilm) {
            $adjustments[IntentEnum::SEARCH_PROJECTION_BY_FILM->value] = $this->getRuleBoost(IntentEnum::SEARCH_PROJECTION_BY_FILM);
        }
        if ($hasCount) {
            $adjustments[IntentEnum::COUNT_PROJECTIONS->value] = $this->getRuleBoost(IntentEnum::COUNT_PROJECTIONS);
        }
        if ($hasCurrent) {
            $adjustments[IntentEnum::GET_CURRENT_PROJECTION->value] = $this->getRuleBoost(IntentEnum::GET_CURRENT_PROJECTION);
        }
        if ($hasNext) {
            $adjustments[IntentEnum::GET_NEXT_PROJECTION->value] = $this->getRuleBoost(IntentEnum::GET_NEXT_PROJECTION);
        }
        if ($hasOrientation) {
            $adjustments[IntentEnum::ORIENTATION_HELP->value] = $this->getRuleBoost(IntentEnum::ORIENTATION_HELP);
        }
        if ($hasProgram) {
            $adjustments[IntentEnum::GET_DAY_PROGRAM->value] = $this->getRuleBoost(IntentEnum::GET_DAY_PROGRAM);
        }
        if ($hasHelp) {
            $adjustments[IntentEnum::HELP->value] = $this->getRuleBoost(IntentEnum::HELP);
        }

        return $adjustments;
    }

    private function getRuleBoost(IntentEnum $intent): float
    {
        $value = $this->ruleBoosts[$intent->value] ?? 0.06;

        return (float) $value;
    }

    /**
     * Similarité cosinus entre deux vecteurs.
     *
     * Les vecteurs étant déjà normalisés (L2) par le serveur d'embeddings,
     * la similarité cosinus se réduit au produit scalaire.
     *
     * @param float[] $a
     * @param float[] $b
     */
    private function cosineSimilarity(array $a, array $b): float
    {
        $count = min(\count($a), \count($b));
        if (0 === $count) {
            return 0.0;
        }

        $dotProduct = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        for ($i = 0; $i < $count; ++$i) {
            $dotProduct += $a[$i] * $b[$i];
            $normA += $a[$i] * $a[$i];
            $normB += $b[$i] * $b[$i];
        }

        $normA = sqrt($normA);
        $normB = sqrt($normB);

        if ($normA < 1e-10 || $normB < 1e-10) {
            return 0.0;
        }

        return $dotProduct / ($normA * $normB);
    }
}


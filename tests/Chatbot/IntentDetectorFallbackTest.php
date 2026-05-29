<?php

namespace App\Tests\Chatbot;

use App\Application\Chatbot\Service\EmbeddingServiceException;
use App\Application\Chatbot\Service\IntentDetectionResult;
use App\Application\Chatbot\Service\IntentDetector;
use App\Application\Chatbot\Service\IntentScorer;
use App\Application\Chatbot\Service\SemanticIntentClassifier;
use App\Application\Chatbot\Service\SimilarityCalculator;
use App\Domain\Chatbot\Intent\IntentEnum;
use PHPUnit\Framework\TestCase;

/**
 * Tests du IntentDetector refactorisé (sémantique + fallback regex).
 */
class IntentDetectorFallbackTest extends TestCase
{
    private IntentScorer $scorer;

    protected function setUp(): void
    {
        $similarityCalculator = new SimilarityCalculator();
        $this->scorer = new IntentScorer($similarityCalculator);
    }

    /**
     * Quand le classifieur sémantique n'est pas configuré,
     * le détecteur utilise le fallback regex.
     */
    public function testFallsBackToRegexWhenNoSemanticClassifier(): void
    {
        $detector = new IntentDetector($this->scorer);

        $result = $detector->detect('Quel film passe à 14h ?');

        $this->assertTrue($result->isSuccessful());
        $this->assertSame(IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT, $result->intent);
    }

    /**
     * Quand le classifieur sémantique retourne un résultat confiant,
     * le détecteur l'utilise directement.
     */
    public function testUsesSemanticResultWhenConfident(): void
    {
        $semanticResult = new IntentDetectionResult(
            intent: IntentEnum::GET_DAY_PROGRAM,
            confidence: 0.85,
            isAmbiguous: false,
            reason: 'Intent sémantique : get_day_program (score: 0.8500)',
        );

        $semantic = $this->createMock(SemanticIntentClassifier::class);
        $semantic->method('classify')->willReturn($semanticResult);

        $detector = new IntentDetector($this->scorer, $semantic);

        $result = $detector->detect('Programme de demain');

        $this->assertTrue($result->isSuccessful());
        $this->assertSame(IntentEnum::GET_DAY_PROGRAM, $result->intent);
        $this->assertStringContainsString('sémantique', $result->reason);
    }

    /**
     * Quand le classifieur sémantique retourne UNKNOWN (score trop bas),
     * le détecteur tente le fallback regex.
     */
    public function testFallsBackToRegexWhenSemanticScoreTooLow(): void
    {
        $semanticResult = new IntentDetectionResult(
            intent: IntentEnum::UNKNOWN,
            confidence: 0.20,
            isAmbiguous: false,
            reason: 'Score sémantique insuffisant (0.2000 < 0.45)',
        );

        $semantic = $this->createMock(SemanticIntentClassifier::class);
        $semantic->method('classify')->willReturn($semanticResult);

        $detector = new IntentDetector($this->scorer, $semantic);

        // Phrase que le regex sait bien détecter
        $result = $detector->detect('aide');

        $this->assertTrue($result->isSuccessful());
        $this->assertSame(IntentEnum::HELP, $result->intent);
    }

    /**
     * Quand le serveur d'embeddings est indisponible (exception),
     * le détecteur bascule en regex sans planter.
     */
    public function testFallsBackToRegexWhenSemanticThrows(): void
    {
        $semantic = $this->createMock(SemanticIntentClassifier::class);
        $semantic->method('classify')
            ->willThrowException(new EmbeddingServiceException('Connection refused'));

        $detector = new IntentDetector($this->scorer, $semantic);

        $result = $detector->detect('Combien de films demain ?');

        $this->assertTrue($result->isSuccessful());
        $this->assertSame(IntentEnum::COUNT_PROJECTIONS, $result->intent);
    }

    /**
     * Quand le classifieur sémantique retourne une ambiguïté,
     * le détecteur la remonte telle quelle (pas de fallback regex).
     */
    public function testReturnsAmbiguousFromSemantic(): void
    {
        $semanticResult = new IntentDetectionResult(
            intent: null,
            confidence: 0.72,
            isAmbiguous: true,
            reason: 'Ambiguïté sémantique entre A et B',
        );

        $semantic = $this->createMock(SemanticIntentClassifier::class);
        $semantic->method('classify')->willReturn($semanticResult);

        $detector = new IntentDetector($this->scorer, $semantic);

        $result = $detector->detect('test ambigu');

        $this->assertTrue($result->isAmbiguous);
        $this->assertNull($result->intent);
    }

    /**
     * Le texte vide retourne UNKNOWN sans appeler aucun classifieur.
     */
    public function testEmptyTextReturnsUnknownWithoutClassification(): void
    {
        $semantic = $this->createMock(SemanticIntentClassifier::class);
        $semantic->expects($this->never())->method('classify');

        $detector = new IntentDetector($this->scorer, $semantic);

        $result = $detector->detect('');

        $this->assertTrue($result->isUnknown());
        $this->assertSame('Texte vide', $result->reason);
    }
}


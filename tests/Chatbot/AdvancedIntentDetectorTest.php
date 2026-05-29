<?php

namespace App\Tests\Chatbot;

use App\Application\Chatbot\Service\IntentDetector;
use App\Application\Chatbot\Service\IntentScorer;
use App\Application\Chatbot\Service\SimilarityCalculator;
use App\Domain\Chatbot\Intent\IntentEnum;
use PHPUnit\Framework\TestCase;

/**
 * Tests pour les intents avances du chatbot.
 * Verification que le systeme detecte correctement les nouvelles intentions.
 */
class AdvancedIntentDetectorTest extends TestCase
{
    private IntentDetector $detector;

    protected function setUp(): void
    {
        $similarityCalculator = new SimilarityCalculator();
        $scorer = new IntentScorer($similarityCalculator);
        $this->detector = new IntentDetector($scorer);
    }

    // Tests GET_CURRENT_PROJECTION
    public function testDetectCurrentProjectionWithMaintenant(): void
    {
        $result = $this->detector->detect('Que se passe-t-il en ce moment ?');
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::GET_CURRENT_PROJECTION, $result->intent);
    }

    public function testDetectCurrentProjectionWithActuellement(): void
    {
        $result = $this->detector->detect('Quelles projections actuellement ?');
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::GET_CURRENT_PROJECTION, $result->intent);
    }

    // Tests GET_NEXT_PROJECTION
    public function testDetectNextProjection(): void
    {
        $result = $this->detector->detect('Quelle est la prochaine projection ?');
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::GET_NEXT_PROJECTION, $result->intent);
    }

    public function testDetectNextProjectionWithSalle(): void
    {
        $result = $this->detector->detect('Prochain film dans cette salle ?');
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::GET_NEXT_PROJECTION, $result->intent);
    }

    // Tests SEARCH_PROJECTION_BY_TIMESLOT
    public function testDetectProjectionsInRangeAfter(): void
    {
        $result = $this->detector->detect("Quels films après 20h aujourd'hui ?");
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT, $result->intent);
    }

    public function testDetectProjectionsInRangeCeSoir(): void
    {
        $result = $this->detector->detect('Films ce soir ?');
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT, $result->intent);
    }

    public function testDetectProjectionsInRangeBetween(): void
    {
        $result = $this->detector->detect('Projections entre 14h et 17h');
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT, $result->intent);
    }

    // Tests COUNT_PROJECTIONS
    public function testDetectCountProjections(): void
    {
        $result = $this->detector->detect("Combien de films aujourd'hui ?");
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::COUNT_PROJECTIONS, $result->intent);
    }

    public function testDetectCountProjectionsCeSoir(): void
    {
        $result = $this->detector->detect('Combien de projections ce soir ?');
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::COUNT_PROJECTIONS, $result->intent);
    }

    // Tests ORIENTATION_HELP
    public function testDetectOrientationHelp(): void
    {
        $result = $this->detector->detect('Où dois-je aller pour la projection de 18h ?');
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::ORIENTATION_HELP, $result->intent);
    }

    // Tests HELP avances
    public function testDetectHelpCapabilities(): void
    {
        $result = $this->detector->detect('Que puis-je te demander ?');
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::HELP, $result->intent);
    }

    public function testDetectHelpProjection(): void
    {
        $result = $this->detector->detect("Qu'est-ce qu'une projection ?");
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::HELP, $result->intent);
    }

    // Test de non-ambiguite
    public function testNoAmbiguityBetweenCurrentAndNext(): void
    {
        $resultCurrent = $this->detector->detect('Que passe maintenant ?');
        $resultNext = $this->detector->detect('Que passe ensuite ?');
        // Les deux doivent etre detectes clairement
        $this->assertFalse($resultCurrent->isAmbiguous);
        $this->assertFalse($resultNext->isAmbiguous);
    }

    // Test explicabilite
    public function testAllScoresAvailable(): void
    {
        $result = $this->detector->detect('Combien de films demain ?');
        $this->assertNotEmpty($result->allScores);
        $this->assertNotEmpty($result->reason);
    }
}

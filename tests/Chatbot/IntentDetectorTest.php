<?php

namespace App\Tests\Chatbot;

use App\Application\Chatbot\Service\IntentDetector;
use App\Application\Chatbot\Service\IntentScorer;
use App\Application\Chatbot\Service\SimilarityCalculator;
use App\Domain\Chatbot\Intent\IntentEnum;
use PHPUnit\Framework\TestCase;

class IntentDetectorTest extends TestCase
{
    private IntentDetector $detector;

    protected function setUp(): void
    {
        $similarityCalculator = new SimilarityCalculator();
        $scorer = new IntentScorer($similarityCalculator);
        $this->detector = new IntentDetector($scorer);
    }

    public function testDetectProjectionByTimeIntent(): void
    {
        $result = $this->detector->detect('Quel film passe a 14h ?');
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT, $result->intent);
    }

    public function testDetectProjectionByFilmIntent(): void
    {
        $result = $this->detector->detect('Ou passe le film Avatar ?');
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::SEARCH_PROJECTION_BY_FILM, $result->intent);
    }

    public function testDetectDayProgramIntent(): void
    {
        $result = $this->detector->detect('Programme de demain');
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::GET_DAY_PROGRAM, $result->intent);
    }

    public function testDetectHelpIntent(): void
    {
        $result = $this->detector->detect('aide');
        $this->assertTrue($result->isSuccessful());
        $this->assertEquals(IntentEnum::HELP, $result->intent);
    }

    public function testDetectUnknownForGibberish(): void
    {
        $result = $this->detector->detect('asdfghjkl qwerty');
        $this->assertTrue($result->isUnknown());
    }

    public function testDetectUnknownForEmptyInput(): void
    {
        $result = $this->detector->detect('');
        $this->assertTrue($result->isUnknown());
    }

    public function testReasonIsExplicit(): void
    {
        $result = $this->detector->detect('Film a 14h demain');
        $this->assertNotEmpty($result->reason);
    }
}

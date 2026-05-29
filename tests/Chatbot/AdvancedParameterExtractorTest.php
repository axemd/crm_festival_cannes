<?php

namespace App\Tests\Chatbot;

use App\Application\Chatbot\Service\ParameterExtractor;
use PHPUnit\Framework\TestCase;

/**
 * Tests pour les extractions de parametres avancees.
 */
class AdvancedParameterExtractorTest extends TestCase
{
    private ParameterExtractor $extractor;

    protected function setUp(): void
    {
        $this->extractor = new ParameterExtractor();
    }

    // Tests extraction de plages horaires
    public function testExtractTimeRangeBetween(): void
    {
        $params = $this->extractor->extract('Films entre 14h et 18h');
        $this->assertNotNull($params->timeStart);
        $this->assertNotNull($params->timeEnd);
        $this->assertEquals('14:00', $params->timeStart->format('H:i'));
        $this->assertEquals('18:00', $params->timeEnd->format('H:i'));
    }

    public function testExtractTimeRangeAfter(): void
    {
        $params = $this->extractor->extract('Films apres 20h');
        $this->assertNotNull($params->timeStart);
        $this->assertEquals('20:00', $params->timeStart->format('H:i'));
        $this->assertEquals('23:59', $params->timeEnd->format('H:i'));
    }

    public function testExtractTimeRangeBefore(): void
    {
        $params = $this->extractor->extract('Films avant 16h');
        $this->assertNotNull($params->timeEnd);
        $this->assertEquals('00:00', $params->timeStart->format('H:i'));
        $this->assertEquals('16:00', $params->timeEnd->format('H:i'));
    }

    // Tests extraction de contexte temporel
    public function testExtractTimeContextCeSoir(): void
    {
        $params = $this->extractor->extract('Films ce soir');
        $this->assertEquals('ce_soir', $params->timeContext);
    }

    public function testExtractTimeContextCetApresMidi(): void
    {
        $params = $this->extractor->extract('Projections cet apres-midi');
        $this->assertEquals('cet_apres_midi', $params->timeContext);
    }

    public function testExtractTimeContextMaintenant(): void
    {
        $params = $this->extractor->extract('Que se passe-t-il maintenant ?');
        $this->assertEquals('maintenant', $params->timeContext);
    }

    public function testExtractTimeContextEnCeMoment(): void
    {
        $params = $this->extractor->extract('Films en ce moment');
        $this->assertEquals('maintenant', $params->timeContext);
    }

    // Tests methodes utilitaires
    public function testGetTimeRangeForContextCeSoir(): void
    {
        $range = $this->extractor->getTimeRangeForContext('ce_soir');
        $this->assertEquals('18:00', $range['start']->format('H:i'));
        $this->assertEquals('23:59', $range['end']->format('H:i'));
    }

    public function testGetTimeRangeForContextCeApresMidi(): void
    {
        $range = $this->extractor->getTimeRangeForContext('cet_apres_midi');
        $this->assertEquals('12:00', $range['start']->format('H:i'));
        $this->assertEquals('18:00', $range['end']->format('H:i'));
    }

    public function testGetTimeRangeForContextCeMatin(): void
    {
        $range = $this->extractor->getTimeRangeForContext('ce_matin');
        $this->assertEquals('06:00', $range['start']->format('H:i'));
        $this->assertEquals('12:00', $range['end']->format('H:i'));
    }

    // Tests hasTimeRange
    public function testHasTimeRangeWithExplicitRange(): void
    {
        $params = $this->extractor->extract('Films entre 14h et 18h');
        $this->assertTrue($params->hasTimeRange());
    }

    public function testHasTimeRangeWithContext(): void
    {
        $params = $this->extractor->extract('Films ce soir');
        $this->assertTrue($params->hasTimeRange());
    }

    public function testHasTimeRangeWithoutRange(): void
    {
        $params = $this->extractor->extract('Quel film demain');
        $this->assertFalse($params->hasTimeRange());
    }

    // Tests getEffectiveDate
    public function testGetEffectiveDateWithExplicitDate(): void
    {
        $params = $this->extractor->extract('Programme de demain');
        $effectiveDate = $params->getEffectiveDate();
        $tomorrow = new \DateTimeImmutable('tomorrow');
        $this->assertEquals($tomorrow->format('Y-m-d'), $effectiveDate->format('Y-m-d'));
    }

    public function testGetEffectiveDateWithoutDate(): void
    {
        $params = $this->extractor->extract('Films ce soir');
        $effectiveDate = $params->getEffectiveDate();
        $today = new \DateTimeImmutable('today');
        $this->assertEquals($today->format('Y-m-d'), $effectiveDate->format('Y-m-d'));
    }

    // Tests combinaisons
    public function testExtractMultipleParams(): void
    {
        $params = $this->extractor->extract('Films apres 20h demain salle Debussy');
        $this->assertNotNull($params->timeStart);
        $this->assertNotNull($params->date);
        $this->assertNotNull($params->location);
    }
}

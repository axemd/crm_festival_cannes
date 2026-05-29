<?php

namespace App\Tests\Chatbot;

use App\Application\Chatbot\Service\ParameterExtractor;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour ParameterExtractor.
 * Vérifie l'extraction de dates, heures, films et salles.
 */
class ParameterExtractorTest extends TestCase
{
    private ParameterExtractor $extractor;

    protected function setUp(): void
    {
        $this->extractor = new ParameterExtractor();
    }

    // ===== Date Extraction Tests =====

    public function testExtractDateToday(): void
    {
        $params = $this->extractor->extract("Quel film passe aujourd'hui ?");

        $this->assertNotNull($params->date);
        $this->assertEquals(
            (new \DateTimeImmutable('today'))->format('Y-m-d'),
            $params->date->format('Y-m-d')
        );
    }

    public function testExtractDateTomorrow(): void
    {
        $params = $this->extractor->extract('Programme de demain');

        $this->assertNotNull($params->date);
        $this->assertEquals(
            (new \DateTimeImmutable('tomorrow'))->format('Y-m-d'),
            $params->date->format('Y-m-d')
        );
    }

    public function testExtractDateNumeric(): void
    {
        $params = $this->extractor->extract('Que passe-t-on le 15/05 ?');

        $this->assertNotNull($params->date);
        $this->assertEquals('05', $params->date->format('m'));
        $this->assertEquals('15', $params->date->format('d'));
    }

    public function testExtractDateTextual(): void
    {
        $params = $this->extractor->extract('Programme du 20 mai');

        $this->assertNotNull($params->date);
        $this->assertEquals('05', $params->date->format('m'));
        $this->assertEquals('20', $params->date->format('d'));
    }

    public function testExtractDateWeekday(): void
    {
        $params = $this->extractor->extract('Que voir lundi ?');

        $this->assertNotNull($params->date);
        // Should be next Monday
        $this->assertEquals('1', $params->date->format('N')); // Monday is 1
    }

    public function testExtractNoDate(): void
    {
        $params = $this->extractor->extract('Où passe le film Avatar ?');

        $this->assertNull($params->date);
    }

    // ===== Time Extraction Tests =====

    public function testExtractTimeHFormat(): void
    {
        $params = $this->extractor->extract('Quel film à 14h ?');

        $this->assertNotNull($params->time);
        $this->assertEquals('14:00', $params->time->format('H:i'));
    }

    public function testExtractTimeHMinutesFormat(): void
    {
        $params = $this->extractor->extract('Projection à 14h30');

        $this->assertNotNull($params->time);
        $this->assertEquals('14:30', $params->time->format('H:i'));
    }

    public function testExtractTimeColonFormat(): void
    {
        $params = $this->extractor->extract('Séance de 20:15');

        $this->assertNotNull($params->time);
        $this->assertEquals('20:15', $params->time->format('H:i'));
    }

    public function testExtractTimeMidi(): void
    {
        $params = $this->extractor->extract('Film à midi');

        $this->assertNotNull($params->time);
        $this->assertEquals('12:00', $params->time->format('H:i'));
    }

    public function testExtractTimeMinuit(): void
    {
        $params = $this->extractor->extract('Séance de minuit');

        $this->assertNotNull($params->time);
        $this->assertEquals('00:00', $params->time->format('H:i'));
    }

    public function testExtractTimeHeures(): void
    {
        $params = $this->extractor->extract('Film à 18 heures');

        $this->assertNotNull($params->time);
        $this->assertEquals('18:00', $params->time->format('H:i'));
    }

    public function testExtractNoTime(): void
    {
        $params = $this->extractor->extract('Où passe Avatar ?');

        $this->assertNull($params->time);
    }

    // ===== Film Extraction Tests =====

    public function testExtractFilmWithQuotes(): void
    {
        $params = $this->extractor->extract('Où passe le film "Inception" ?');

        $this->assertNotNull($params->film);
        $this->assertEquals('Inception', $params->film);
    }

    public function testExtractFilmAfterOuPasse(): void
    {
        $params = $this->extractor->extract('Où passe Avatar ?');

        $this->assertNotNull($params->film);
        $this->assertStringContainsString('Avatar', $params->film);
    }

    // ===== Location Extraction Tests =====

    public function testExtractLocationSalle(): void
    {
        $params = $this->extractor->extract('Programme de la salle Debussy');

        $this->assertNotNull($params->location);
        $this->assertStringContainsString('Debussy', $params->location);
    }

    public function testExtractLocationDansLaSalle(): void
    {
        $params = $this->extractor->extract('Que passe-t-on dans la salle Lumière ?');

        $this->assertNotNull($params->location);
        $this->assertStringContainsString('Lumière', $params->location);
    }

    // ===== Combined Extraction Tests =====

    public function testExtractMultipleParameters(): void
    {
        $params = $this->extractor->extract('Quel film passe à 14h demain ?');

        $this->assertNotNull($params->date);
        $this->assertNotNull($params->time);
        $this->assertEquals('14:00', $params->time->format('H:i'));
    }

    public function testExtractComplexQuery(): void
    {
        $params = $this->extractor->extract('Programme de la salle Debussy le 20 mai à 14h30');

        $this->assertNotNull($params->location);
        $this->assertNotNull($params->date);
        $this->assertNotNull($params->time);
    }

    // ===== Raw Values Tests =====

    public function testRawValuesContainExtractedData(): void
    {
        $params = $this->extractor->extract('Film à 14h demain');

        $raw = $params->toArray();
        $this->assertArrayHasKey('raw', $raw);
    }

    // ===== Missing Parameters Tests =====

    public function testGetMissingParameters(): void
    {
        $params = $this->extractor->extract('Quel film ?');

        $missing = $params->getMissingParameters(['date', 'time']);

        $this->assertContains('date', $missing);
        $this->assertContains('time', $missing);
    }

    public function testHasParameter(): void
    {
        $params = $this->extractor->extract('À 14h demain');

        $this->assertTrue($params->has('time'));
        $this->assertTrue($params->has('date'));
        $this->assertFalse($params->has('film'));
    }
}

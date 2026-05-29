<?php

namespace App\Tests\Chatbot;

use App\Application\Chatbot\Service\EntityExtractionClient;
use App\Application\Chatbot\Service\ParameterExtractor;
use PHPUnit\Framework\TestCase;

class ParameterExtractorNerTest extends TestCase
{
    public function testUsesNerStructuredEntitiesWhenAvailable(): void
    {
        $nerClient = $this->createMock(EntityExtractionClient::class);
        $nerClient->method('extract')->willReturn([
            'entities' => [
                ['label' => 'FILM', 'text' => 'Inception'],
                ['label' => 'TIME', 'text' => '14:30'],
                ['label' => 'DATE', 'text' => 'tomorrow'],
                ['label' => 'LOCATION', 'text' => 'debussy'],
            ],
            'structured' => [
                'film' => 'Inception',
                'time' => '14:30',
                'date' => 'tomorrow',
                'location' => 'debussy',
                'time_start' => null,
                'time_end' => null,
                'time_context' => null,
            ],
        ]);

        $extractor = new ParameterExtractor($nerClient);
        $params = $extractor->extract('Ou passe Inception demain a 14h30 en salle Debussy ?');

        $this->assertSame('Inception', $params->film);
        $this->assertSame('debussy', $params->location);
        $this->assertNotNull($params->time);
        $this->assertSame('14:30', $params->time->format('H:i'));
        $this->assertNotNull($params->date);
        $this->assertSame((new \DateTimeImmutable('tomorrow'))->format('Y-m-d'), $params->date->format('Y-m-d'));
        $this->assertTrue((bool) ($params->rawValues['ner_used'] ?? false));
    }

    public function testFallsBackToRegexWhenNerUnavailable(): void
    {
        $nerClient = $this->createMock(EntityExtractionClient::class);
        $nerClient->method('extract')->willThrowException(new \RuntimeException('NER down'));

        $extractor = new ParameterExtractor($nerClient);
        $params = $extractor->extract('Programme de la salle Debussy demain a 14h');

        $this->assertNotNull($params->date);
        $this->assertNotNull($params->time);
        $this->assertNotNull($params->location);
        $this->assertFalse((bool) ($params->rawValues['ner_used'] ?? true));
    }

    public function testExtractsTimeRangeFromNer(): void
    {
        $nerClient = $this->createMock(EntityExtractionClient::class);
        $nerClient->method('extract')->willReturn([
            'entities' => [],
            'structured' => [
                'film' => null,
                'time' => null,
                'date' => 'today',
                'location' => null,
                'time_start' => '19:00',
                'time_end' => '22:00',
                'time_context' => null,
            ],
        ]);

        $extractor = new ParameterExtractor($nerClient);
        $params = $extractor->extract('Que voir entre 19h et 22h ?');

        $this->assertNotNull($params->timeStart);
        $this->assertNotNull($params->timeEnd);
        $this->assertSame('19:00', $params->timeStart->format('H:i'));
        $this->assertSame('22:00', $params->timeEnd->format('H:i'));
    }
}


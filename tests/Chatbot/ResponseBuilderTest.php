<?php

namespace App\Tests\Chatbot;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\Service\ResponseBuilder;
use App\Domain\Chatbot\Intent\IntentEnum;
use PHPUnit\Framework\TestCase;

class ResponseBuilderTest extends TestCase
{
    private ResponseBuilder $builder;

    protected function setUp(): void
    {
        $this->builder = new ResponseBuilder();
    }

    public function testBuildProjectionResultsEmpty(): void
    {
        $response = $this->builder->buildProjectionResults([], IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT);
        $this->assertEquals(ChatResponse::TYPE_NO_RESULT, $response->type);
        $this->assertStringContainsString('Aucune projection', $response->message);
    }

    public function testBuildProjectionResultsSingle(): void
    {
        $results = [[
            'film' => 'Avatar',
            'salle' => 'Debussy',
            'date' => '20/05/2026',
            'heure_debut' => '14:00',
            'heure_fin' => '16:30',
        ]];
        $response = $this->builder->buildProjectionResults($results, IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT);
        $this->assertEquals(ChatResponse::TYPE_SUCCESS, $response->type);
        $this->assertStringContainsString('Avatar', $response->message);
        $this->assertStringContainsString('Debussy', $response->message);
    }

    public function testBuildProjectionResultsMultiple(): void
    {
        $results = [
            ['film' => 'Film1', 'salle' => 'Salle1', 'date' => '20/05', 'heure_debut' => '14:00'],
            ['film' => 'Film2', 'salle' => 'Salle2', 'date' => '20/05', 'heure_debut' => '16:00'],
        ];
        $response = $this->builder->buildProjectionResults($results, IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT);
        $this->assertEquals(ChatResponse::TYPE_SUCCESS, $response->type);
        $this->assertStringContainsString('Film1', $response->message);
        $this->assertStringContainsString('Film2', $response->message);
    }

    public function testBuildClarificationRequest(): void
    {
        $response = $this->builder->buildClarificationRequest(['date'], IntentEnum::GET_DAY_PROGRAM);
        $this->assertEquals(ChatResponse::TYPE_CLARIFICATION, $response->type);
        $this->assertStringContainsString('date', $response->message);
    }

    public function testBuildHelp(): void
    {
        $response = $this->builder->buildHelp();
        $this->assertEquals(ChatResponse::TYPE_HELP, $response->type);
        $this->assertStringContainsString('Festival de Cannes', $response->message);
    }

    public function testBuildFilmNotFound(): void
    {
        $response = $this->builder->buildFilmNotFound('Film Inexistant');
        $this->assertEquals(ChatResponse::TYPE_NO_RESULT, $response->type);
        $this->assertStringContainsString('Film Inexistant', $response->message);
    }

    public function testBuildFilmNotFoundWithSuggestions(): void
    {
        $response = $this->builder->buildFilmNotFoundWithSuggestions('Avtar', ['Avatar', 'Avatar 2']);
        $this->assertEquals(ChatResponse::TYPE_NO_RESULT, $response->type);
        $this->assertStringContainsString('Avatar', $response->message);
    }

    public function testBuildUnknownResponse(): void
    {
        $response = $this->builder->buildUnknownResponse();
        $this->assertEquals(ChatResponse::TYPE_ERROR, $response->type);
    }
}

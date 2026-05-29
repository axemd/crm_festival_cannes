<?php

namespace App\Tests\Chatbot;

use App\Application\Chatbot\Service\ParameterExtractor;
use PHPUnit\Framework\TestCase;

class ChatbotContextTest extends TestCase
{
    private ParameterExtractor $extractor;

    protected function setUp(): void
    {
        $this->extractor = new ParameterExtractor();
    }

    public function testExtractFilmFromContext(): void
    {
        $history = [
            ['role' => 'user', 'content' => 'Où passe le film X ?'],
            ['role' => 'assistant', 'content' => '🎬 Quel film recherchez-vous ?']
        ];

        $input = 'trump';

        $params = $this->extractor->extract($input, $history);

        $this->assertEquals('trump', $params->film, 'Le film aurait dû être extrait du contexte.');
    }

    public function testExtractLocationFromContext(): void
    {
        $history = [
            ['role' => 'user', 'content' => 'Programme de la salle ?'],
            ['role' => 'assistant', 'content' => '📍 Dans quelle salle ?']
        ];

        $input = 'Debussy';

        $params = $this->extractor->extract($input, $history);

        $this->assertEquals('Debussy', $params->location, 'La salle aurait dû être extraite du contexte.');
    }

    public function testIgnoreContextIfIrrelevant(): void
    {
        $history = [
            ['role' => 'user', 'content' => 'Bonjour'],
            ['role' => 'assistant', 'content' => 'Bonjour ! Comment puis-je vous aider ?']
        ];

        $input = 'trump';

        $params = $this->extractor->extract($input, $history);

        $this->assertNull($params->film, 'Le film ne devrait pas être extrait si le contexte ne le demande pas.');
        $this->assertNull($params->location, 'La salle ne devrait pas être extraite.');
    }
}

<?php

namespace App\Tests\Chatbot;

use App\Application\Chatbot\ChatbotService;
use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\Service\IntentDetector;
use App\Application\Chatbot\Service\ParameterExtractor;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class ChatbotNaturalLanguageTest extends KernelTestCase
{
    private ChatbotService $chatbot;
    private ParameterExtractor $extractor;
    private IntentDetector $detector;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $this->chatbot = $container->get(ChatbotService::class);
        $this->extractor = $container->get(ParameterExtractor::class);
        $this->detector = $container->get(IntentDetector::class);
    }

    /**
     * Teste que les dates formulées naturellement sont bien extraites.
     * @dataProvider naturalDateProvider
     */
    public function testNaturalDateExtraction(string $input, string $expectedDate): void
    {
        $params = $this->extractor->extract($input);

        $this->assertNotNull($params->date, "La date n'a pas été détectée dans : $input");
        $this->assertEquals(
            $expectedDate,
            $params->date->format('Y-m-d'),
            "La date extraite pour '$input' est incorrecte."
        );
    }

    public static function naturalDateProvider(): \Generator
    {
        $year = date('Y');
        // lundi 6 février -> 202X-02-06
        yield ['quoi le lundi 6 fevrier', "$year-02-06"];
        yield ['program du 6 fevrier', "$year-02-06"];
        yield ['quoi le lundi 6 fevrier', "$year-02-06"];
        yield ['program du 6 fevrier', "$year-02-06"];
        yield ['c est quoi le 14 juillet', "$year-07-14"];
        yield ['je veux voir un film le 25 decembre', "$year-12-25"];
        yield ['programme du 14fevrier', "$year-02-14"]; // New case: missing space
    }

    /**
     * Teste que les questions "quoi le..." déclenchent bien le bon intent.
     * @dataProvider naturalQuestionProvider
     */
    public function testNaturalQuestionsIntent(string $input, string $expectedIntent): void
    {
        $result = $this->detector->detect($input);

        $this->assertTrue($result->isConfident(), "L'intent n'est pas confiant pour : $input");
        $this->assertEquals(
            $expectedIntent,
            $result->intent->value,
            "L'intent détecté pour '$input' est incorrect."
        );
    }

    public static function naturalQuestionProvider(): \Generator
    {
        yield ['quoi le lundi 6 fevrier', 'get_day_program'];
        yield ['il y a quoi ce soir', 'search_projection_by_timeslot'];
        yield ['qu\'est-ce qu\'il y a demain', 'get_day_program'];
        yield ['programme du 6 fevrier', 'get_day_program'];
        yield ['quoi ce soir', 'search_projection_by_timeslot'];
        yield ['il y a quoi ce matin', 'search_projection_by_timeslot'];
    }

    /**
     * Test d'intégration complet sur la réponse
     */
    public function testFullFlow(): void
    {
        // On demande le programme d'une date spécifique
        $response = $this->chatbot->process('quoi le lundi 6 fevrier');

        // Accepter SUCCESS ou NO_RESULT (car la DB est vide en test)
        $this->assertTrue(
            $response->isSuccess() || $response->type === ChatResponse::TYPE_NO_RESULT,
            "La réponse devrait être success ou no_result, mais c'est : {$response->type}"
        );
        $this->assertEquals('get_day_program', $response->detectedIntent->value);
        $this->assertNotNull($response->parameters->date);
    }
}

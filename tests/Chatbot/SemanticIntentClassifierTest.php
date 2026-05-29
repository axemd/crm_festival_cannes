<?php

namespace App\Tests\Chatbot;

use App\Application\Chatbot\Service\EmbeddingClient;
use App\Application\Chatbot\Service\SemanticIntentClassifier;
use App\Domain\Chatbot\Intent\IntentEnum;
use PHPUnit\Framework\TestCase;

class SemanticIntentClassifierTest extends TestCase
{
    private function createTempExamples(array $examples): string
    {
        $path = sys_get_temp_dir() . '/chatbot_test_examples_' . uniqid() . '.json';
        file_put_contents($path, json_encode($examples, JSON_PRETTY_PRINT));

        return $path;
    }

    private function createClassifier(
        array $examples,
        array $queryEmbeddings,
        array $exampleEmbeddings,
        float $threshold = 0.45,
        float $ambiguityGap = 0.05,
        int $topK = 3,
        array $ruleBoosts = [],
        bool $serverAvailable = true,
    ): SemanticIntentClassifier {
        $examplesPath = $this->createTempExamples($examples);

        $embeddingClient = $this->createMock(EmbeddingClient::class);
        $embeddingClient->method('getEmbedding')->willReturnCallback(
            static fn (string $text): array => $queryEmbeddings[$text] ?? [0.0, 0.0, 0.0]
        );
        $embeddingClient->method('getEmbeddings')->willReturnCallback(
            static function (array $texts) use ($exampleEmbeddings): array {
                return array_map(
                    static fn (string $text): array => $exampleEmbeddings[$text] ?? [0.0, 0.0, 0.0],
                    $texts
                );
            }
        );
        $embeddingClient->method('isAvailable')->willReturn($serverAvailable);

        return new SemanticIntentClassifier(
            embeddingClient: $embeddingClient,
            examplesPath: $examplesPath,
            confidenceThreshold: $threshold,
            ambiguityGap: $ambiguityGap,
            topK: $topK,
            ruleBoosts: $ruleBoosts,
        );
    }

    public function testClassifiesUsingWeightedTopKVote(): void
    {
        $examples = [
            'search_projection_by_film' => ['film A', 'film B'],
            'search_projection_by_timeslot' => ['a 14h'],
        ];
        $exampleEmbeddings = [
            'film A' => [1.0, 0.0, 0.0],
            'film B' => [0.9, 0.1, 0.0],
            'a 14h' => [0.0, 1.0, 0.0],
        ];
        $queryEmbeddings = ['query film' => [0.92, 0.08, 0.0]];

        $classifier = $this->createClassifier($examples, $queryEmbeddings, $exampleEmbeddings, topK: 3);
        $result = $classifier->classify('query film');

        $this->assertTrue($result->isSuccessful());
        $this->assertSame(IntentEnum::SEARCH_PROJECTION_BY_FILM, $result->intent);
        $this->assertCount(2, $result->allScores);
    }

    public function testRuleBoostHelpsDisambiguateLocation(): void
    {
        $examples = [
            'search_projection_by_timeslot' => ['quoi a 18h'],
            'search_projection_by_location' => ['dans la salle debussy'],
        ];
        $exampleEmbeddings = [
            'quoi a 18h' => [0.8, 0.6, 0.0],
            'dans la salle debussy' => [0.6, 0.8, 0.0],
        ];
        $queryEmbeddings = ['salle ?' => [0.7, 0.7, 0.0]];

        $classifier = $this->createClassifier(
            $examples,
            $queryEmbeddings,
            $exampleEmbeddings,
            topK: 2,
            ruleBoosts: ['search_projection_by_location' => 0.10]
        );
        $result = $classifier->classify('salle ?');

        $this->assertTrue($result->isSuccessful());
        $this->assertSame(IntentEnum::SEARCH_PROJECTION_BY_LOCATION, $result->intent);
    }

    public function testReturnsUnknownWhenBelowThreshold(): void
    {
        $examples = ['help' => ['aide']];
        $exampleEmbeddings = ['aide' => [1.0, 0.0, 0.0]];
        $queryEmbeddings = ['noise' => [0.1, 0.1, 0.1]];

        $classifier = $this->createClassifier(
            $examples,
            $queryEmbeddings,
            $exampleEmbeddings,
            threshold: 0.95,
            topK: 1
        );
        $result = $classifier->classify('noise');

        $this->assertTrue($result->isUnknown());
        $this->assertStringContainsString('insuffisant', $result->reason);
    }

    public function testReturnsAmbiguousWhenGapTooSmall(): void
    {
        $examples = [
            'search_projection_by_timeslot' => ['a 18h'],
            'search_projection_by_location' => ['dans salle'],
        ];
        $exampleEmbeddings = [
            'a 18h' => [0.7, 0.7, 0.0],
            'dans salle' => [0.71, 0.69, 0.0],
        ];
        $queryEmbeddings = ['ambiguous query' => [0.7, 0.7, 0.0]];

        $classifier = $this->createClassifier(
            $examples,
            $queryEmbeddings,
            $exampleEmbeddings,
            threshold: 0.20,
            ambiguityGap: 0.20,
            topK: 2
        );
        $result = $classifier->classify('ambiguous query');

        $this->assertTrue($result->isAmbiguous);
        $this->assertNotEmpty($result->candidates);
        $this->assertStringContainsString('Ambiguite', $result->reason);
    }

    public function testAllScoresAreSortedDesc(): void
    {
        $examples = [
            'search_projection_by_film' => ['film avatar'],
            'help' => ['aide moi'],
            'get_day_program' => ['programme demain'],
        ];
        $exampleEmbeddings = [
            'film avatar' => [1.0, 0.0, 0.0],
            'aide moi' => [0.0, 1.0, 0.0],
            'programme demain' => [0.0, 0.0, 1.0],
        ];
        $queryEmbeddings = ['avatar?' => [0.85, 0.10, 0.05]];

        $classifier = $this->createClassifier(
            $examples,
            $queryEmbeddings,
            $exampleEmbeddings,
            topK: 3
        );

        $result = $classifier->classify('avatar?');

        $this->assertNotEmpty($result->allScores);
        $scores = array_map(static fn ($score) => $score->score, $result->allScores);
        $sorted = $scores;
        rsort($sorted);
        $this->assertSame($sorted, $scores);
    }

    public function testIsAvailableDependsOnExamplesFileAndServer(): void
    {
        $examples = ['help' => ['aide']];
        $exampleEmbeddings = ['aide' => [1.0, 0.0, 0.0]];
        $queryEmbeddings = ['x' => [1.0, 0.0, 0.0]];

        $classifierAvailable = $this->createClassifier(
            $examples,
            $queryEmbeddings,
            $exampleEmbeddings,
            serverAvailable: true
        );
        $classifierUnavailable = $this->createClassifier(
            $examples,
            $queryEmbeddings,
            $exampleEmbeddings,
            serverAvailable: false
        );

        $this->assertTrue($classifierAvailable->isAvailable());
        $this->assertFalse($classifierUnavailable->isAvailable());
    }

    public function testThrowsWhenExamplesFileMissing(): void
    {
        $embeddingClient = $this->createMock(EmbeddingClient::class);
        $embeddingClient->method('isAvailable')->willReturn(true);

        $classifier = new SemanticIntentClassifier(
            embeddingClient: $embeddingClient,
            examplesPath: '/nonexistent/intent_examples.json'
        );

        $this->expectException(\RuntimeException::class);
        $classifier->classify('test');
    }
}


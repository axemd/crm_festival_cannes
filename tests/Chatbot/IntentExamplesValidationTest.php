<?php

namespace App\Tests\Chatbot;

use App\Domain\Chatbot\Intent\IntentEnum;
use PHPUnit\Framework\TestCase;

/**
 * Tests de validation du fichier intent_examples.json.
 *
 * Vérifie la cohérence entre les exemples déclarés et les intents
 * réellement définis dans IntentEnum.
 */
class IntentExamplesValidationTest extends TestCase
{
    private array $examples;

    protected function setUp(): void
    {
        $path = __DIR__.'/../../config/chatbot/intent_examples.json';
        $this->assertFileExists($path, 'Le fichier intent_examples.json doit exister.');

        $content = file_get_contents($path);
        $this->examples = json_decode($content, true);

        $this->assertIsArray($this->examples, 'intent_examples.json doit contenir un objet JSON valide.');
    }

    /**
     * Chaque clé du JSON doit correspondre à un intent valide dans IntentEnum.
     */
    public function testAllExampleKeysAreValidIntents(): void
    {
        foreach (array_keys($this->examples) as $intentValue) {
            $intent = IntentEnum::tryFrom($intentValue);
            $this->assertNotNull(
                $intent,
                "L'intent '{$intentValue}' dans intent_examples.json n'existe pas dans IntentEnum."
            );
            $this->assertNotSame(
                IntentEnum::UNKNOWN,
                $intent,
                "L'intent UNKNOWN ne doit pas avoir de phrases d'exemple."
            );
        }
    }

    /**
     * Chaque intent (sauf UNKNOWN) de IntentEnum doit avoir des exemples.
     */
    public function testAllIntentsHaveExamples(): void
    {
        foreach (IntentEnum::cases() as $intent) {
            if (IntentEnum::UNKNOWN === $intent) {
                continue;
            }

            $this->assertArrayHasKey(
                $intent->value,
                $this->examples,
                "L'intent '{$intent->value}' de IntentEnum n'a pas d'exemples dans intent_examples.json."
            );
        }
    }

    /**
     * Chaque intent doit avoir au minimum 8 phrases d'exemple.
     */
    public function testMinimumExamplesPerIntent(): void
    {
        foreach ($this->examples as $intent => $phrases) {
            $this->assertIsArray($phrases, "Les exemples de '{$intent}' doivent être un tableau.");
            $this->assertGreaterThanOrEqual(
                8,
                \count($phrases),
                "L'intent '{$intent}' n'a que ".\count($phrases)." exemples (minimum 8 requis)."
            );
        }
    }

    /**
     * Aucune phrase ne doit être vide ou constituée uniquement d'espaces.
     */
    public function testNoEmptyPhrases(): void
    {
        foreach ($this->examples as $intent => $phrases) {
            foreach ($phrases as $i => $phrase) {
                $this->assertIsString($phrase, "L'exemple #{$i} de '{$intent}' doit être une chaîne.");
                $this->assertNotEmpty(
                    trim($phrase),
                    "L'exemple #{$i} de '{$intent}' est vide."
                );
            }
        }
    }

    /**
     * Aucune phrase ne doit être dupliquée au sein d'un même intent.
     */
    public function testNoDuplicatesWithinIntent(): void
    {
        foreach ($this->examples as $intent => $phrases) {
            $normalized = array_map('mb_strtolower', $phrases);
            $unique = array_unique($normalized);
            $this->assertCount(
                \count($normalized),
                $unique,
                "L'intent '{$intent}' contient des phrases en doublon."
            );
        }
    }

    /**
     * Le nombre total de phrases doit être suffisant pour une base d'exemples.
     */
    public function testTotalExamplesCount(): void
    {
        $total = array_sum(array_map('count', $this->examples));

        $expectedMinimum = (\count(IntentEnum::cases()) - 1) * 8;

        // Au minimum 8 phrases par intent (hors UNKNOWN)
        $this->assertGreaterThanOrEqual(
            $expectedMinimum,
            $total,
            "Le nombre total de phrases d'exemple ({$total}) est insuffisant."
        );
    }
}


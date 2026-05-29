<?php

namespace App\Tests\Chatbot;

use App\Application\Chatbot\Service\SimilarityCalculator;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour SimilarityCalculator.
 * Vérifie les algorithmes Jaro-Winkler, Dice et Jaccard.
 */
class SimilarityCalculatorTest extends TestCase
{
    private SimilarityCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new SimilarityCalculator();
    }

    // ===== Jaro-Winkler Tests =====

    public function testJaroWinklerIdenticalStrings(): void
    {
        $score = $this->calculator->jaroWinkler('film', 'film');
        $this->assertEquals(1.0, $score);
    }

    public function testJaroWinklerCaseInsensitive(): void
    {
        $score = $this->calculator->jaroWinkler('Film', 'FILM');
        $this->assertEquals(1.0, $score);
    }

    public function testJaroWinklerSimilarWords(): void
    {
        // "programme" vs "programm" should be very similar
        $score = $this->calculator->jaroWinkler('programme', 'programm');
        $this->assertGreaterThan(0.9, $score);
    }

    public function testJaroWinklerDifferentWords(): void
    {
        $score = $this->calculator->jaroWinkler('film', 'salle');
        $this->assertLessThan(0.7, $score);
    }

    public function testJaroWinklerEmptyStrings(): void
    {
        $score = $this->calculator->jaroWinkler('', '');
        $this->assertEquals(1.0, $score);
    }

    public function testJaroWinklerOneEmpty(): void
    {
        $score = $this->calculator->jaroWinkler('film', '');
        $this->assertEquals(0.0, $score);
    }

    public function testJaroWinklerTypoCorrection(): void
    {
        // Fautes de frappe courantes
        $score = $this->calculator->jaroWinkler('projection', 'projecion');
        $this->assertGreaterThan(0.9, $score);
    }

    // ===== Dice Coefficient Tests =====

    public function testDiceIdenticalStrings(): void
    {
        $score = $this->calculator->dice('programme', 'programme');
        $this->assertEquals(1.0, $score);
    }

    public function testDiceSimilarStrings(): void
    {
        $score = $this->calculator->dice('projection', 'projections');
        $this->assertGreaterThan(0.8, $score);
    }

    public function testDiceDifferentStrings(): void
    {
        $score = $this->calculator->dice('film', 'salle');
        $this->assertLessThan(0.5, $score);
    }

    public function testDiceEmptyStrings(): void
    {
        $score = $this->calculator->dice('', '');
        $this->assertEquals(1.0, $score);
    }

    // ===== Jaccard Tests =====

    public function testJaccardIdenticalStrings(): void
    {
        $score = $this->calculator->jaccard('cinéma', 'cinéma');
        $this->assertEquals(1.0, $score);
    }

    public function testJaccardSimilarStrings(): void
    {
        $score = $this->calculator->jaccard('séance', 'séances');
        $this->assertGreaterThan(0.6, $score);
    }

    // ===== Combined Score Tests =====

    public function testCombinedScoreIdentical(): void
    {
        $score = $this->calculator->combinedScore('festival', 'festival');
        $this->assertEquals(1.0, $score);
    }

    public function testCombinedScoreSimilar(): void
    {
        $score = $this->calculator->combinedScore('projection', 'projections');
        $this->assertGreaterThan(0.85, $score);
    }

    // ===== French Specific Tests =====

    public function testFrenchAccents(): void
    {
        $score = $this->calculator->jaroWinkler('séance', 'seance');
        // Should handle accents reasonably
        $this->assertGreaterThan(0.8, $score);
    }

    public function testFrenchWords(): void
    {
        // Test with typical festival words
        $score = $this->calculator->jaroWinkler('réalisateur', 'réalisatrice');
        $this->assertGreaterThan(0.85, $score);
    }
}

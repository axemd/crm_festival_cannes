<?php

namespace App\Application\Chatbot\Service;

class SimilarityCalculator
{
    public function jaroWinkler(string $s1, string $s2, float $prefixScale = 0.1): float
    {
        $s1 = mb_strtolower($s1);
        $s2 = mb_strtolower($s2);

        if ($s1 === $s2) {
            return 1.0;
        }

        $jaro = $this->jaro($s1, $s2);

        $prefixLength = 0;
        $maxPrefix = min(4, min(mb_strlen($s1), mb_strlen($s2)));

        for ($i = 0; $i < $maxPrefix; ++$i) {
            if (mb_substr($s1, $i, 1) === mb_substr($s2, $i, 1)) {
                ++$prefixLength;
            } else {
                break;
            }
        }

        return $jaro + ($prefixLength * $prefixScale * (1 - $jaro));
    }

    private function jaro(string $s1, string $s2): float
    {
        $len1 = mb_strlen($s1);
        $len2 = mb_strlen($s2);

        if (0 === $len1 && 0 === $len2) {
            return 1.0;
        }

        if (0 === $len1 || 0 === $len2) {
            return 0.0;
        }

        $matchWindow = max(0, intdiv(max($len1, $len2), 2) - 1);

        $s1Matches = array_fill(0, $len1, false);
        $s2Matches = array_fill(0, $len2, false);

        $matches = 0;
        $transpositions = 0;

        for ($i = 0; $i < $len1; ++$i) {
            $start = max(0, $i - $matchWindow);
            $end = min($i + $matchWindow + 1, $len2);

            for ($j = $start; $j < $end; ++$j) {
                if ($s2Matches[$j] || mb_substr($s1, $i, 1) !== mb_substr($s2, $j, 1)) {
                    continue;
                }
                $s1Matches[$i] = true;
                $s2Matches[$j] = true;
                ++$matches;
                break;
            }
        }

        if (0 === $matches) {
            return 0.0;
        }

        $k = 0;
        for ($i = 0; $i < $len1; ++$i) {
            if (!$s1Matches[$i]) {
                continue;
            }
            while (!$s2Matches[$k]) {
                ++$k;
            }
            if (mb_substr($s1, $i, 1) !== mb_substr($s2, $k, 1)) {
                ++$transpositions;
            }
            ++$k;
        }

        return (
            ($matches / $len1) +
            ($matches / $len2) +
            (($matches - $transpositions / 2) / $matches)
        ) / 3;
    }

    public function dice(string $s1, string $s2, int $n = 2): float
    {
        $ngrams1 = $this->generateNgrams($s1, $n);
        $ngrams2 = $this->generateNgrams($s2, $n);

        if (empty($ngrams1) && empty($ngrams2)) {
            return 1.0;
        }

        if (empty($ngrams1) || empty($ngrams2)) {
            return 0.0;
        }

        $intersection = count(array_intersect_key($ngrams1, $ngrams2));

        return (2.0 * $intersection) / (count($ngrams1) + count($ngrams2));
    }

    public function jaccard(string $s1, string $s2, int $n = 2): float
    {
        $ngrams1 = $this->generateNgrams($s1, $n);
        $ngrams2 = $this->generateNgrams($s2, $n);

        if (empty($ngrams1) && empty($ngrams2)) {
            return 1.0;
        }

        if (empty($ngrams1) || empty($ngrams2)) {
            return 0.0;
        }

        $intersection = count(array_intersect_key($ngrams1, $ngrams2));
        $union = count(array_unique(array_merge(array_keys($ngrams1), array_keys($ngrams2))));

        return $intersection / $union;
    }

    private function generateNgrams(string $s, int $n): array
    {
        $s = mb_strtolower($s);
        $len = mb_strlen($s);

        if ($len < $n) {
            return [$s => true];
        }

        $ngrams = [];
        for ($i = 0; $i <= $len - $n; ++$i) {
            $ngram = mb_substr($s, $i, $n);
            $ngrams[$ngram] = true;
        }

        return $ngrams;
    }

    public function combinedScore(string $s1, string $s2, float $jaroWeight = 0.6): float
    {
        $jaroScore = $this->jaroWinkler($s1, $s2);
        $diceScore = $this->dice($s1, $s2);

        return ($jaroWeight * $jaroScore) + ((1 - $jaroWeight) * $diceScore);
    }
}

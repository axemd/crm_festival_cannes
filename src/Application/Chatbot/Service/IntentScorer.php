<?php

namespace App\Application\Chatbot\Service;

use App\Application\Chatbot\DTO\IntentScore;
use App\Domain\Chatbot\Intent\IntentEnum;
use App\Domain\Chatbot\Intent\IntentPatterns;

class IntentScorer
{
    public function __construct(
        private readonly SimilarityCalculator $similarityCalculator,
    ) {
    }

    public function scoreAll(string $text): array
    {
        $scores = [];
        $weights = IntentPatterns::getScoringWeights();
        $keywords = IntentPatterns::getKeywords();
        $patterns = IntentPatterns::getRegexPatterns();
        $thresholds = IntentPatterns::getThresholds();

        $textWords = $this->tokenize($text);

        $hasTime = (bool) preg_match('/\d{1,2}[h:]\d{0,2}/i', $text);
        $hasDate = (bool) preg_match('/(?:demain|aujourd|lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche|\d{1,2}[\/\-]\d{1,2})/iu', $text);
        $hasFilmName = (bool) preg_match('/(?:film\s+)?["\«][^"\»]+["\»]|film\s+[A-Z][a-zA-Z]+/iu', $text);
        $hasOuPasse = (bool) preg_match('/o[uù]\s+passe|quand\s+passe|[aà]\s+quelle\s+heure\s+passe/iu', $text);
        $hasDansLaSalle = (bool) preg_match('/dans\s+la\s+salle|programme\s+(?:de|dans)\s+la\s+salle|salle\s+[A-ZÀ-ÿ]/iu', $text);

        foreach (IntentEnum::cases() as $intent) {
            if (IntentEnum::UNKNOWN === $intent) {
                continue;
            }

            $breakdown = [
                'regex' => 0.0,
                'keyword_exact' => 0.0,
                'keyword_similar' => 0.0,
                'ngram' => 0.0,
                'specificity_bonus' => 0.0,
            ];
            $matchedPatterns = [];
            $matchedKeywords = [];

            $intentPatterns = $patterns[$intent->value] ?? [];
            foreach ($intentPatterns as $pattern) {
                if (preg_match($pattern, $text)) {
                    $breakdown['regex'] = $weights['regex_match'];
                    $matchedPatterns[] = $pattern;
                    break;
                }
            }

            $intentKeywords = $keywords[$intent->value] ?? [];
            $exactMatches = 0;
            $longestMatchLength = 0;

            foreach ($intentKeywords as $keyword) {
                if ($this->containsPhrase($text, $keyword)) {
                    ++$exactMatches;
                    $matchedKeywords[] = $keyword;
                    $keywordLength = mb_strlen($keyword);
                    if ($keywordLength > $longestMatchLength) {
                        $longestMatchLength = $keywordLength;
                    }
                }
            }

            if ($exactMatches > 0) {
                $breakdown['keyword_exact'] = min(1.0, $exactMatches / 2) * $weights['keyword_exact'];
                $breakdown['specificity_bonus'] = min(0.2, $longestMatchLength / 50);
            }

            if (0 === $exactMatches) {
                $maxSimilarScore = 0.0;
                foreach ($textWords as $textWord) {
                    if (mb_strlen($textWord) < 4) {
                        continue;
                    }

                    foreach ($intentKeywords as $keyword) {
                        $keywordWords = $this->tokenize($keyword);

                        foreach ($keywordWords as $keywordWord) {
                            if (mb_strlen($keywordWord) < 4) {
                                continue;
                            }

                            $similarity = $this->similarityCalculator->jaroWinkler($textWord, $keywordWord);

                            if ($similarity >= $thresholds['jaro_winkler_threshold']) {
                                $maxSimilarScore = max($maxSimilarScore, $similarity);
                                $matchedKeywords[] = "{$keyword} (~{$textWord})";
                            }
                        }
                    }
                }

                if ($maxSimilarScore > 0) {
                    $breakdown['keyword_similar'] = $maxSimilarScore * $weights['keyword_similar'];
                }
            }

            if (0.0 === $breakdown['regex']) {
                $maxDiceScore = 0.0;
                foreach ($textWords as $textWord) {
                    if (mb_strlen($textWord) < 4) {
                        continue;
                    }

                    foreach ($intentKeywords as $keyword) {
                        $keywordWords = $this->tokenize($keyword);

                        foreach ($keywordWords as $keywordWord) {
                            if (mb_strlen($keywordWord) < 4) {
                                continue;
                            }

                            $diceScore = $this->similarityCalculator->dice($textWord, $keywordWord);
                            $maxDiceScore = max($maxDiceScore, $diceScore);
                        }
                    }
                }

                if ($maxDiceScore > 0.5) {
                    $breakdown['ngram'] = $maxDiceScore * $weights['ngram_similarity'];
                }
            }

            $contextBonus = 0.0;

            $hasMaintenant = (bool) preg_match('/maintenant|en\s+ce\s+moment|actuellement/iu', $text);
            $hasProchain = (bool) preg_match('/prochaine?|suivante?|ensuite|bient[oô]t/iu', $text);
            $hasCombien = (bool) preg_match('/combien/iu', $text);
            $hasOuAller = (bool) preg_match('/o[uù]\s+(?:dois-je\s+)?aller|direction|orientation/iu', $text);
            $hasRange = (bool) preg_match('/entre|apr[eè]s\s+\d|avant\s+\d|ce\s+soir|cet\s+apr[eè]s/iu', $text);
            $hasComment = (bool) preg_match('/comment\s+(?:[çc]a\s+)?(?:marche|fonctionne)|que\s+puis-je|qu\'est-ce\s+qu\'un/iu', $text);
            $hasProjection = (bool) preg_match('/projection/iu', $text);

            $malus = 0.0;
            if ($this->isOutOfScope($text)) {
                $malus = 2.0;
            }

            switch ($intent) {
                case IntentEnum::SEARCH_PROJECTION_BY_FILM:
                    if ($hasOuAller) {
                        $malus = 0.50;
                    } elseif ($hasCombien) {
                        $malus = 0.45;
                    } elseif ($hasDansLaSalle || $hasRange) {
                        $malus = 0.20;
                    } elseif (!$hasMaintenant && !$hasProchain && !$hasOuAller && ($hasOuPasse || $hasFilmName)) {
                        $contextBonus = 0.45;
                    }
                    break;

                case IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT:
                    if ($hasTime || $hasRange) {
                        $contextBonus = 0.45;
                    }
                    if ($hasFilmName && !$hasTime && !$hasRange) {
                        $malus = 0.20;
                    }
                    if ($hasDansLaSalle && !$hasTime && !$hasRange) {
                        $malus = 0.20;
                    }
                    break;

                case IntentEnum::SEARCH_PROJECTION_BY_LOCATION:
                    if ($hasDansLaSalle) {
                        $contextBonus = 0.50;
                    }
                    if ($hasOuAller) {
                        $malus = 0.25;
                    }
                    if ($hasFilmName && !$hasDansLaSalle) {
                        $malus = 0.15;
                    }
                    break;

                case IntentEnum::GET_DAY_PROGRAM:
                    if ($hasDate && !$hasTime && !$hasRange && !$hasCombien) {
                        $contextBonus = 0.15;
                    }
                    break;

                case IntentEnum::GET_CURRENT_PROJECTION:
                    if ($hasMaintenant) {
                        $contextBonus = 0.30;
                    }
                    break;

                case IntentEnum::GET_NEXT_PROJECTION:
                    if ($hasProchain && !$hasRange) {
                        $contextBonus = 0.30;
                    }
                    break;

                case IntentEnum::COUNT_PROJECTIONS:
                    if ($hasCombien) {
                        $contextBonus = 0.60;
                    }
                    break;

                case IntentEnum::ORIENTATION_HELP:
                    if ($hasOuAller) {
                        $contextBonus = 0.60;
                    }
                    break;

                case IntentEnum::HELP:
                    if ($hasComment) {
                        $contextBonus = 0.45;
                    } elseif ($hasProjection) {
                        $contextBonus = 0.05;
                    }
                    break;
            }

            $breakdown['context_bonus'] = $contextBonus;
            $breakdown['context_malus'] = -$malus;

            $totalScore = array_sum($breakdown);

            $totalScore = max(0.0, $totalScore);

            $totalScore = min(1.0, $totalScore);

            $scores[] = new IntentScore(
                intent: $intent,
                score: $totalScore,
                breakdown: $breakdown,
                matchedPatterns: $matchedPatterns,
                matchedKeywords: array_unique($matchedKeywords)
            );
        }

        usort($scores, function (IntentScore $a, IntentScore $b) {
            if (abs($a->score - $b->score) > 0.001) {
                return $b->score <=> $a->score;
            }
            return $b->breakdown['regex'] <=> $a->breakdown['regex'];
        });

        return $scores;
    }

    private function tokenize(string $text): array
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}\s\-\']/u', ' ', $text);
        $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);

        return array_filter($words, fn($w) => mb_strlen($w) >= 2);
    }

    private function containsPhrase(string $text, string $phrase): bool
    {
        $text = mb_strtolower($text);
        $phrase = mb_strtolower($phrase);

        return str_contains($text, $phrase);
    }

    private function isOutOfScope(string $text): bool
    {

        $outOfScopePatterns = [
            '/\b(manger|repas|dîner|dejeuner|déjeuner|pizza|mcdo|kebab|faim|nourriture|boire|bouteille|eau|restaurant|resto)\b/iu',
            '/\b(météo|temps|pleuvoir|soleil)\b/iu',
        ];

        foreach ($outOfScopePatterns as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }

        return false;
    }
}

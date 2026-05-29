<?php

namespace App\Application\Chatbot\Service;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Domain\Chatbot\Intent\IntentEnum;

class ResponseBuilder
{
    private const TEMPLATES = [
        'projection_single' => 'Le %date% à %time%, le film « %film% » est projeté en salle %salle%.',
        'projection_multiple_intro' => 'Voici les projections trouvées :',
        'projection_item' => '• %date% à %time% - « %film% » en salle %salle%',
        'projection_none' => 'Aucune projection trouvée pour les critères demandés.',

        'day_program_intro' => 'Programme du %date% :',
        'day_program_salle' => "\nSalle %salle% :",
        'day_program_item' => '  • %time_start%-%time_end% : « %film% »',
        'day_program_empty' => 'Aucune projection prévue le %date%.',

        'current_projection_intro' => 'En ce moment (%time%) :',
        'current_projection_item' => "• « %film% » en salle %salle% (jusqu'à %time_end%)",
        'current_projection_none' => 'Aucune projection en cours actuellement (%time%).',

        'next_projection_intro' => 'Prochaines projections :',
        'next_projection_item' => '• %dans% : « %film% » le %date% à %time% en salle %salle%',
        'next_projection_single' => 'Prochaine projection %dans% : « %film% » le %date% à %time% en salle %salle%.',
        'next_projection_none' => 'Aucune projection à venir.',

        'range_projection_intro' => 'Projections %range_desc% le %date% :',
        'range_projection_item' => '• %time% - « %film% » en salle %salle%',
        'range_projection_none' => 'Aucune projection trouvée %range_desc% le %date%.',

        'count_result' => 'Le %date%%range_desc%, il y a %count_projections% projection%plural_proj%%count_films_info%.',
        'count_films_info' => ' (%count_films% film%plural_film% différent%plural_film%)',

        'orientation_intro' => 'Pour la projection de %time% :',
        'orientation_item' => '• Rendez-vous en **salle %salle%** pour « %film% » (capacité : %capacite% places)',
        'orientation_single' => 'Pour la projection de %time%, rendez-vous en **salle %salle%** pour « %film% ».',
        'orientation_none' => 'Aucune projection trouvée à %time%.',
        'orientation_none_location' => 'Aucune projection trouvée dans la salle %salle%.',

        'missing_date' => 'Pour quelle date souhaitez-vous cette information ?',
        'missing_time' => 'À quelle heure précisément ?',
        'missing_film' => 'Quel film recherchez-vous ?',
        'missing_location' => 'Dans quelle salle ?',
        'missing_multiple' => "J'ai besoin de plus d'informations : %params%.",

        'film_not_found' => "Je n'ai pas trouvé le film « %film% » dans le programme.",
        'film_not_found_suggestions' => "Je n'ai pas trouvé « %film% ». Vouliez-vous dire :\n%suggestions%",
        'salle_not_found' => 'Je ne connais pas la salle « %salle% ».',
        'salle_not_found_suggestions' => "Je ne connais pas la salle « %salle% ». Vouliez-vous dire :\n%suggestions%",

        'ambiguous' => 'Je ne suis pas sûr de comprendre votre demande. Pouvez-vous reformuler ?',
        'unknown' => "Je n'ai pas compris votre question. Tapez « aide » pour voir ce que je peux faire.",

        'help_intro' => "**Assistant Festival de Cannes**\n\nVoici ce que vous pouvez me demander :",
        'help_examples' => [
            '• Quel film passe à 14h demain ?',
            '• Où passe le film X ?',
            '• Programme de la salle Debussy',
            '• Que voir le 20 mai ?',
            '• Que se passe-t-il en ce moment ?',
            '• Quelle est la prochaine projection ?',
            "• Combien de films aujourd'hui ?",
            '• Films après 20h ce soir',
            '• Où dois-je aller pour la projection de 18h ?',
            '• Quand passe le film [nom du film] ?',
        ],

        'help_projection' => 'Une **projection** est une plage horaire pendant laquelle un film est diffusé dans une salle. Chaque projection a une heure de début et une heure de fin.',
        'help_planning' => "Le **planning** du festival organise les projections par jour et par salle. Vous pouvez demander le programme d'une journée ou chercher un film spécifique.",
        'help_capabilities' => "Je peux vous aider à :\n• Trouver un film par heure, date ou salle\n• Consulter le programme d'une journée\n• Savoir ce qui passe maintenant ou bientôt\n• Compter les projections\n• Vous orienter vers la bonne salle",

        'error' => "Une erreur s'est produite. Veuillez réessayer.",
    ];

    public function buildProjectionResults(array $results, IntentEnum $intent, array $context = []): ChatResponse
    {
        if (empty($results)) {
            return ChatResponse::noResult(
                self::TEMPLATES['projection_none'],
                $intent
            );
        }

        if (1 === count($results)) {
            $r = $results[0];
            $message = $this->fillTemplate(self::TEMPLATES['projection_single'], [
                '%time%' => $r['heure_debut'],
                '%date%' => $r['date'],
                '%film%' => $r['film'],
                '%salle%' => $r['salle'],
            ]);

            return ChatResponse::success($message, $results, $intent);
        }

        $lines = [self::TEMPLATES['projection_multiple_intro']];

        foreach ($results as $r) {
            $lines[] = $this->fillTemplate(self::TEMPLATES['projection_item'], [
                '%date%' => $r['date'] ?? '',
                '%time%' => $r['heure_debut'],
                '%film%' => $r['film'],
                '%salle%' => $r['salle'],
            ]);
        }

        return ChatResponse::success(implode("\n", $lines), $results, $intent);
    }

    public function buildDayProgram(
        array $programBySalle,
        \DateTimeInterface $date,
        array $context = [],
    ): ChatResponse {
        if (empty($programBySalle)) {
            $message = $this->fillTemplate(self::TEMPLATES['day_program_empty'], [
                '%date%' => $this->formatDate($date),
            ]);

            return ChatResponse::noResult($message, IntentEnum::GET_DAY_PROGRAM);
        }

        $lines = [
            $this->fillTemplate(self::TEMPLATES['day_program_intro'], [
                '%date%' => $this->formatDate($date),
            ]),
        ];

        foreach ($programBySalle as $salle => $projections) {
            $lines[] = $this->fillTemplate(self::TEMPLATES['day_program_salle'], [
                '%salle%' => $salle,
            ]);

            foreach ($projections as $projection) {
                $lines[] = $this->fillTemplate(self::TEMPLATES['day_program_item'], [
                    '%time_start%' => $projection['heure_debut'],
                    '%time_end%' => $projection['heure_fin'],
                    '%film%' => $projection['film'],
                ]);
            }
        }

        $flatResults = [];
        foreach ($programBySalle as $salle => $projections) {
            foreach ($projections as $projection) {
                $flatResults[] = array_merge($projection, ['salle' => $salle]);
            }
        }

        return ChatResponse::success(implode("\n", $lines), $flatResults, IntentEnum::GET_DAY_PROGRAM);
    }

    public function buildClarificationRequest(array $missingParams, IntentEnum $intent): ChatResponse
    {
        if (1 === count($missingParams)) {
            $param = $missingParams[0];
            $templateKey = "missing_{$param}";
            $message = self::TEMPLATES[$templateKey] ?? self::TEMPLATES['missing_multiple'];
        } else {
            $paramNames = array_map(fn($p) => $this->translateParam($p), $missingParams);
            $message = $this->fillTemplate(self::TEMPLATES['missing_multiple'], [
                '%params%' => implode(', ', $paramNames),
            ]);
        }

        return ChatResponse::clarification($message, $missingParams, $intent);
    }

    public function buildFilmNotFound(string $searchedFilm): ChatResponse
    {
        $message = $this->fillTemplate(self::TEMPLATES['film_not_found'], [
            '%film%' => $searchedFilm,
        ]);

        return ChatResponse::noResult($message, IntentEnum::SEARCH_PROJECTION_BY_FILM);
    }

    public function buildFilmNotFoundWithSuggestions(string $searchedFilm, array $suggestions): ChatResponse
    {
        $suggestionLines = array_map(fn($s) => "• « {$s} »", $suggestions);

        $message = $this->fillTemplate(self::TEMPLATES['film_not_found_suggestions'], [
            '%film%' => $searchedFilm,
            '%suggestions%' => implode("\n", $suggestionLines),
        ]);

        return ChatResponse::noResult($message, IntentEnum::SEARCH_PROJECTION_BY_FILM);
    }

    public function buildSalleNotFound(string $searchedSalle): ChatResponse
    {
        $message = $this->fillTemplate(self::TEMPLATES['salle_not_found'], [
            '%salle%' => $searchedSalle,
        ]);

        return ChatResponse::noResult($message, IntentEnum::SEARCH_PROJECTION_BY_LOCATION);
    }

    public function buildSalleNotFoundWithSuggestions(string $searchedSalle, array $suggestions): ChatResponse
    {
        $suggestionLines = array_map(fn($s) => "• {$s}", $suggestions);

        $message = $this->fillTemplate(self::TEMPLATES['salle_not_found_suggestions'], [
            '%salle%' => $searchedSalle,
            '%suggestions%' => implode("\n", $suggestionLines),
        ]);

        return ChatResponse::noResult($message, IntentEnum::SEARCH_PROJECTION_BY_LOCATION);
    }

    public function buildAmbiguousResponse(array $candidates = []): ChatResponse
    {
        return ChatResponse::ambiguous(self::TEMPLATES['ambiguous'], $candidates);
    }

    public function buildUnknownResponse(): ChatResponse
    {
        return ChatResponse::error(self::TEMPLATES['unknown']);
    }

    public function buildCurrentProjectionResults(
        array $results,
        \DateTimeInterface $now,
        array $context = [],
    ): ChatResponse {
        $timeStr = $now->format('H:i');

        if (empty($results)) {
            $message = $this->fillTemplate(self::TEMPLATES['current_projection_none'], [
                '%time%' => $timeStr,
            ]);

            return ChatResponse::noResult($message, IntentEnum::GET_CURRENT_PROJECTION);
        }

        $lines = [
            $this->fillTemplate(self::TEMPLATES['current_projection_intro'], [
                '%time%' => $timeStr,
            ]),
        ];

        foreach ($results as $r) {
            $lines[] = $this->fillTemplate(self::TEMPLATES['current_projection_item'], [
                '%film%' => $r['film'],
                '%salle%' => $r['salle'],
                '%time_end%' => $r['heure_fin'],
            ]);
        }

        return ChatResponse::success(implode("\n", $lines), $results, IntentEnum::GET_CURRENT_PROJECTION);
    }

    public function buildNextProjectionResults(
        array $results,
        \DateTimeInterface $now,
        array $context = [],
    ): ChatResponse {
        if (empty($results)) {
            return ChatResponse::noResult(
                self::TEMPLATES['next_projection_none'],
                IntentEnum::GET_NEXT_PROJECTION
            );
        }

        if (1 === count($results)) {
            $r = $results[0];
            $message = $this->fillTemplate(self::TEMPLATES['next_projection_single'], [
                '%dans%' => $r['dans'],
                '%film%' => $r['film'],
                '%date%' => $r['date'] ?? '',
                '%time%' => $r['heure_debut'],
                '%salle%' => $r['salle'],
            ]);

            return ChatResponse::success($message, $results, IntentEnum::GET_NEXT_PROJECTION);
        }

        $lines = [self::TEMPLATES['next_projection_intro']];
        foreach ($results as $r) {
            $lines[] = $this->fillTemplate(self::TEMPLATES['next_projection_item'], [
                '%dans%' => $r['dans'],
                '%film%' => $r['film'],
                '%date%' => $r['date'] ?? '',
                '%time%' => $r['heure_debut'],
                '%salle%' => $r['salle'],
            ]);
        }

        return ChatResponse::success(implode("\n", $lines), $results, IntentEnum::GET_NEXT_PROJECTION);
    }

    public function buildProjectionsInRangeResults(
        array $results,
        \DateTimeInterface $date,
        ?\DateTimeInterface $timeStart,
        ?\DateTimeInterface $timeEnd,
        array $context = [],
    ): ChatResponse {
        $rangeDesc = $this->buildRangeDescription($timeStart, $timeEnd, $context['time_context'] ?? null);
        $dateStr = $this->formatDate($date);

        if (empty($results)) {
            $message = $this->fillTemplate(self::TEMPLATES['range_projection_none'], [
                '%range_desc%' => $rangeDesc,
                '%date%' => $dateStr,
            ]);

            return ChatResponse::noResult($message, IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT);
        }

        $lines = [
            $this->fillTemplate(self::TEMPLATES['range_projection_intro'], [
                '%range_desc%' => $rangeDesc,
                '%date%' => $dateStr,
            ]),
        ];

        foreach ($results as $r) {
            $lines[] = $this->fillTemplate(self::TEMPLATES['range_projection_item'], [
                '%time%' => $r['heure_debut'],
                '%film%' => $r['film'],
                '%salle%' => $r['salle'],
            ]);
        }

        return ChatResponse::success(implode("\n", $lines), $results, IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT);
    }

    public function buildCountResults(
        int $countProjections,
        int $countFilms,
        \DateTimeInterface $date,
        array $context = [],
    ): ChatResponse {
        $dateStr = $this->formatDate($date);
        $rangeDesc = '';

        if (!empty($context['time_start']) || !empty($context['time_end']) || !empty($context['time_context'])) {
            $rangeDesc = ' ' . $this->buildRangeDescription(
                isset($context['time_start']) ? new \DateTimeImmutable($context['time_start']) : null,
                isset($context['time_end']) ? new \DateTimeImmutable($context['time_end']) : null,
                $context['time_context'] ?? null
            );
        }

        $filmsInfo = '';
        if ($countFilms > 0 && $countFilms !== $countProjections) {
            $filmsInfo = $this->fillTemplate(self::TEMPLATES['count_films_info'], [
                '%count_films%' => (string) $countFilms,
                '%plural_film%' => $countFilms > 1 ? 's' : '',
            ]);
        }

        $message = $this->fillTemplate(self::TEMPLATES['count_result'], [
            '%date%' => $dateStr,
            '%range_desc%' => $rangeDesc,
            '%count_projections%' => (string) $countProjections,
            '%plural_proj%' => $countProjections > 1 ? 's' : '',
            '%count_films_info%' => $filmsInfo,
        ]);

        return ChatResponse::success($message, [
            'projections' => $countProjections,
            'films' => $countFilms,
        ], IntentEnum::COUNT_PROJECTIONS);
    }

    public function buildOrientationResults(
        array $results,
        ?\DateTimeInterface $time,
        array $context = [],
    ): ChatResponse {
        $timeStr = $time ? $time->format('H:i') : 'maintenant';

        if (1 === count($results)) {
            $r = $results[0];
            $message = $this->fillTemplate(self::TEMPLATES['orientation_single'], [
                '%time%' => $timeStr,
                '%salle%' => $r['salle'],
                '%film%' => $r['film'],
            ]);

            return ChatResponse::success($message, $results, IntentEnum::ORIENTATION_HELP);
        }

        $lines = [
            $this->fillTemplate(self::TEMPLATES['orientation_intro'], [
                '%time%' => $timeStr,
            ]),
        ];

        foreach ($results as $r) {
            $lines[] = $this->fillTemplate(self::TEMPLATES['orientation_item'], [
                '%salle%' => $r['salle'],
                '%film%' => $r['film'],
                '%capacite%' => (string) $r['capacite'],
            ]);
        }

        return ChatResponse::success(implode("\n", $lines), $results, IntentEnum::ORIENTATION_HELP);
    }

    public function buildOrientationNoResult(?\DateTimeInterface $time, ?string $location): ChatResponse
    {
        if (null !== $location) {
            $message = $this->fillTemplate(self::TEMPLATES['orientation_none_location'], [
                '%salle%' => $location,
            ]);
        } else {
            $message = $this->fillTemplate(self::TEMPLATES['orientation_none'], [
                '%time%' => $time ? $time->format('H:i') : 'cette heure',
            ]);
        }

        return ChatResponse::noResult($message, IntentEnum::ORIENTATION_HELP);
    }

    private function buildRangeDescription(
        ?\DateTimeInterface $timeStart,
        ?\DateTimeInterface $timeEnd,
        ?string $timeContext,
    ): string {
        if (null !== $timeContext) {
            return match ($timeContext) {
                'ce_matin' => 'ce matin',
                'cet_apres_midi' => 'cet après-midi',
                'ce_soir' => 'ce soir',
                'maintenant' => 'en ce moment',
                default => '',
            };
        }

        if (null !== $timeStart && null !== $timeEnd) {
            return sprintf('entre %s et %s', $timeStart->format('H:i'), $timeEnd->format('H:i'));
        }

        if (null !== $timeStart) {
            return sprintf('après %s', $timeStart->format('H:i'));
        }

        if (null !== $timeEnd) {
            return sprintf('avant %s', $timeEnd->format('H:i'));
        }

        return '';
    }

    public function buildHelp(): ChatResponse
    {
        $message = self::TEMPLATES['help_intro'] . "\n\n" . implode("\n", self::TEMPLATES['help_examples']);

        $commands = [];
        foreach (IntentEnum::cases() as $intent) {
            if (IntentEnum::UNKNOWN !== $intent && IntentEnum::HELP !== $intent) {
                $commands[$intent->value] = $intent->getDescription();
            }
        }

        return ChatResponse::help($message, $commands);
    }

    public function buildError(string $message = ''): ChatResponse
    {
        return ChatResponse::error($message ?: self::TEMPLATES['error']);
    }

    private function fillTemplate(string $template, array $values): string
    {
        return str_replace(array_keys($values), array_values($values), $template);
    }

    private function formatDate(\DateTimeInterface $date): string
    {
        $days = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
        $months = [
            1 => 'janvier',
            2 => 'février',
            3 => 'mars',
            4 => 'avril',
            5 => 'mai',
            6 => 'juin',
            7 => 'juillet',
            8 => 'août',
            9 => 'septembre',
            10 => 'octobre',
            11 => 'novembre',
            12 => 'décembre',
        ];

        $dayOfWeek = $days[(int) $date->format('w')];
        $day = (int) $date->format('j');
        $month = $months[(int) $date->format('n')];
        $year = $date->format('Y');

        return "{$dayOfWeek} {$day} {$month} {$year}";
    }

    private function translateParam(string $param): string
    {
        return match ($param) {
            'date' => 'la date',
            'time' => 'l\'heure',
            'film' => 'le titre du film',
            'location' => 'la salle',
            default => $param,
        };
    }
}

<?php

namespace App\Domain\Chatbot\Intent;


enum IntentEnum: string
{
    case SEARCH_PROJECTION_BY_FILM = 'search_projection_by_film';
    case SEARCH_PROJECTION_BY_TIMESLOT = 'search_projection_by_timeslot';
    case SEARCH_PROJECTION_BY_LOCATION = 'search_projection_by_location';
    case GET_DAY_PROGRAM = 'get_day_program';
    case GET_CURRENT_PROJECTION = 'get_current_projection';
    case GET_NEXT_PROJECTION = 'get_next_projection';
    case COUNT_PROJECTIONS = 'count_projections';
    case ORIENTATION_HELP = 'orientation_help';
    case HELP = 'help';
    case UNKNOWN = 'unknown';


    public function getRequiredParameters(): array
    {
        return match ($this) {
            self::SEARCH_PROJECTION_BY_FILM => ['film'],
            self::SEARCH_PROJECTION_BY_TIMESLOT => [],
            self::SEARCH_PROJECTION_BY_LOCATION => ['location'],
            self::GET_DAY_PROGRAM => ['date'],
            self::GET_CURRENT_PROJECTION => [],
            self::GET_NEXT_PROJECTION => [],
            self::COUNT_PROJECTIONS => ['date'],
            self::ORIENTATION_HELP => [],
            self::HELP => [],
            self::UNKNOWN => [],
        };
    }


    public function getOptionalParameters(): array
    {
        return match ($this) {
            self::SEARCH_PROJECTION_BY_FILM => ['date', 'time', 'location'],
            self::SEARCH_PROJECTION_BY_TIMESLOT => ['date', 'time', 'time_start', 'time_end', 'location', 'time_context'],
            self::SEARCH_PROJECTION_BY_LOCATION => ['date', 'time', 'time_start', 'time_end', 'film', 'time_context'],
            self::GET_DAY_PROGRAM => ['location'],
            self::GET_CURRENT_PROJECTION => ['location'],
            self::GET_NEXT_PROJECTION => ['location'],
            self::COUNT_PROJECTIONS => ['location', 'time_start', 'time_end'],
            self::ORIENTATION_HELP => ['time', 'location'],
            self::HELP => [],
            self::UNKNOWN => [],
        };
    }


    public function getDescription(): string
    {
        return match ($this) {
            self::SEARCH_PROJECTION_BY_FILM => 'Trouver les projections d\'un film',
            self::SEARCH_PROJECTION_BY_TIMESLOT => 'Trouver les projections sur un créneau horaire',
            self::SEARCH_PROJECTION_BY_LOCATION => 'Trouver les projections dans une salle donnée',
            self::GET_DAY_PROGRAM => 'Voir le programme complet d\'une journée',
            self::GET_CURRENT_PROJECTION => 'Voir ce qui est projeté en ce moment',
            self::GET_NEXT_PROJECTION => 'Voir la prochaine projection',
            self::COUNT_PROJECTIONS => 'Compter les projections d\'une journée',
            self::ORIENTATION_HELP => 'Aide à l\'orientation (où aller pour une projection)',
            self::HELP => 'Obtenir de l\'aide sur l\'utilisation du chatbot',
            self::UNKNOWN => 'Intention non reconnue',
        };
    }
}

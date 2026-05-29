<?php

namespace App\Domain\Chatbot\Intent;


class IntentPatterns
{

    public static function getKeywords(): array
    {
        return [
            IntentEnum::SEARCH_PROJECTION_BY_FILM->value => [
                'où passe le film',
                'quand passe le film',
                'séances de',
                'seances de',
                'à quelle heure passe',
                'projections de',
            ],
            IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT->value => [
                'quel film passe à',
                'quels films à',
                'entre 10h et 12h',
                'après 18h',
                'avant 14h',
                'ce soir',
                'cet après-midi',
                'ce matin',
                'projections à',
                'il y a quoi ce soir',
                'quoi ce soir',
                'quoi ce matin',
            ],
            IntentEnum::SEARCH_PROJECTION_BY_LOCATION->value => [
                'dans la salle',
                'programme de la salle',
                'quels films dans la salle',
                'projections dans la salle',
                'salle debussy',
                'salle lumiere',
            ],
            IntentEnum::GET_DAY_PROGRAM->value => [
                'programme de',
                'planning',
                'journée',
                'journee',
                'aujourd\'hui',
                'demain',
                'tous les films',
                'toutes les séances',
                'calendrier',
            ],
            IntentEnum::GET_CURRENT_PROJECTION->value => [
                'en ce moment',
                'actuellement',
                'maintenant',
                'qui passe maintenant',
                'en cours',
                'se passe-t-il',
                'que se passe',
                'qu\'est-ce qui passe maintenant',
            ],
            IntentEnum::GET_NEXT_PROJECTION->value => [
                'prochaine projection',
                'prochain film',
                'prochaine séance',
                'après',
                'ensuite',
                'bientôt',
                'à venir',
                'va passer',
                'va être projeté',
            ],
            IntentEnum::COUNT_PROJECTIONS->value => [
                'combien',
                'nombre de',
                'total de',
                'combien de films',
                'combien de projections',
                'combien de séances',
                'combien de seances',
            ],
            IntentEnum::ORIENTATION_HELP->value => [
                'où dois-je aller',
                'ou dois-je aller',
                'où aller',
                'ou aller',
                'comment aller',
                'où se trouve',
                'ou se trouve',
                'quelle salle',
                'orientation',
                'trouver la salle',
                'direction',
            ],
            IntentEnum::HELP->value => [
                'aide',
                'help',
                'comment ça marche',
                'comment ca marche',
                'comment utiliser',
                'que puis-je demander',
                'fonctionnement',
                'capacités',
                'capacites',
                'qu\'est-ce qu\'une projection',
                'qu\'est-ce qu\'un film',
                'comment fonctionne',
            ],
        ];
    }


    public static function getRegexPatterns(): array
    {
        return [
            IntentEnum::SEARCH_PROJECTION_BY_FILM->value => [
                '/o[uù]\s+passe\s+(?:le\s+)?(?:film\s+)?[A-ZÀ-ÿ]/iu',
                '/quand\s+passe\s+(?:le\s+)?(?:film\s+)?[A-ZÀ-ÿ]/iu',
                '/[aà]\s+quelle\s+heure\s+passe\s+(?:le\s+)?(?:film\s+)?[A-ZÀ-ÿ]/iu',
                '/s[ée]ances?\s+(?:du\s+film\s+|de\s+)[A-ZÀ-ÿ]/iu',
                '/projections?\s+du\s+film\s+[A-ZÀ-ÿ]/iu',
            ],
            IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT->value => [
                '/quel(?:s)?\s+film(?:s)?\s+(?:passe|est|sera)?\s*(?:diffus[ée]|projet[ée])?\s*(?:[aà])?\s*\d{1,2}[h:]/iu',
                '/(?:qu\'est-ce\s+qui|que)\s+(?:passe|est\s+diffus[ée])\s*(?:[aà])?\s*\d{1,2}[h:]/iu',
                '/(?:films?|projections?)\s+(?:entre|de)\s+\d{1,2}[h:]\s*(?:et|[aà])\s*\d{1,2}[h:]/iu',
                '/(?:films?|projections?)\s+apr[eè]s\s+\d{1,2}[h:]/iu',
                '/(?:films?|projections?)\s+avant\s+\d{1,2}[h:]/iu',
                '/^(?:quels?\s+)?(?:films?|projections?)\s+ce\s+soir/iu',
                '/^(?:quels?\s+)?(?:films?|projections?)\s+cet\s+apr[eè]s[- ]?midi/iu',
                '/^(?:quels?\s+)?(?:films?|projections?)\s+ce\s+matin/iu',
                '/^(?:il\s+y\s+a\s+)?quoi\s+ce\s+(?:soir|matin)\s*\??$/iu',
            ],
            IntentEnum::SEARCH_PROJECTION_BY_LOCATION->value => [
                '/(?:quels?\s+)?(?:films?|projections?)\s+(?:passent|sont\s+pr[eé]vus)\s+dans\s+la\s+salle/iu',
                '/(?:donne|affiche|montre)\s*(?:moi\s*)?(?:les\s*)?(?:films?|projections?)\s+dans\s+la\s+salle/iu',
                '/programme\s+(?:de|dans)\s+la\s+salle/iu',
                '/salle\s+[A-ZÀ-ÿ][A-Za-zÀ-ÿ\-\s]+(?:\s+demain|\s+aujourd\'hui)?\s*\?*$/iu',
            ],
            IntentEnum::GET_DAY_PROGRAM->value => [
                '/programme\s+(?:de\s+)?(?:demain|aujourd)/iu',
                '/programme\s+du\s+\d{1,2}/iu',
                '/(?:qu\'est-ce\s+qui\s+passe|quels?\s+films?|que\s+voir|quoi\s+voir)\s+(?:demain|aujourd|le|ce)/iu',
                '/(?:il\s+)?y\s+a\s+quoi\s+(?:le|ce|la)\s+(?!soir|matin|aprem|apr[eè]s)/iu',
                '/quoi\s+(?:le|ce)\s+(?!soir|matin|aprem|apr[eè]s)/iu',
                '/qu\'est-ce\s+qu\'il\s+y\s+a\s+(?:le|ce)\s+(?!soir|matin|aprem|apr[eè]s)/iu',
            ],
            IntentEnum::GET_CURRENT_PROJECTION->value => [
                '/(?:qu\'est-ce\s+qui|que)\s+(?:se\s+)?passe\s+(?:en\s+ce\s+moment|maintenant|actuellement)/iu',
                '/(?:projection|film)(?:s)?\s+en\s+cours/iu',
                '/(?:y\s+a-t-il|est-ce\s+qu\'il\s+y\s+a)\s+(?:une?\s+)?projection\s+(?:en\s+cours|maintenant)/iu',
                '/maintenant\s*\?$/iu',
                '/en\s+ce\s+moment\s*\?$/iu',
            ],
            IntentEnum::GET_NEXT_PROJECTION->value => [
                '/(?:quelle?\s+(?:est\s+)?(?:la\s+)?)?prochaine?\s+(?:projection|film|séance)/iu',
                '/(?:quel\s+film|qu\'est-ce\s+qui)\s+(?:va\s+)?(?:passer|être\s+projeté)\s+(?:après|ensuite|bientôt)/iu',
                '/prochain(?:e)?\s+(?:film|projection|séance)\s+(?:dans\s+(?:la\s+|cette\s+)?salle)/iu',
                '/(?:après|ensuite)\s*\?$/iu',
            ],
            IntentEnum::COUNT_PROJECTIONS->value => [
                '/combien\s+(?:de\s+)?(?:films?|projections?|s[eé]ances?)/iu',
                '/nombre\s+(?:de\s+)?(?:films?|projections?|s[eé]ances?)/iu',
                '/(?:total|compte)\s+(?:de\s+)?(?:films?|projections?)/iu',
                '/^combien/iu',
            ],
            IntentEnum::ORIENTATION_HELP->value => [
                '/o[uù]\s+(?:dois-je|je\s+dois)\s+aller/iu',
                '/(?:o[uù]|dans\s+quelle\s+salle)\s+(?:se\s+trouve|est|aura\s+lieu)/iu',
                '/(?:comment|o[uù])\s+(?:trouver|aller\s+(?:à|a|pour))/iu',
                '/direction\s+(?:pour|de)/iu',
            ],
            IntentEnum::HELP->value => [
                '/^(?:aide|help|\?)$/iu',
                '/comment\s+(?:[çc]a\s+marche|utiliser|fonctionne)/iu',
                '/que\s+puis-je\s+(?:te\s+)?demander/iu',
                '/(?:qu\'est-ce\s+qu\'|que\s+signifie)\s+(?:un\s+)?(?:cr[eé]neau|projection)/iu',
            ],
        ];
    }


    public static function getScoringWeights(): array
    {
        return [
            'regex_match' => 1.0,
            'keyword_exact' => 0.7,
            'keyword_similar' => 0.4,
            'ngram_similarity' => 0.3,
        ];
    }


    public static function getThresholds(): array
    {
        return [
            'minimum_score' => 0.30,
            'ambiguity_gap' => 0.05,
            'jaro_winkler_threshold' => 0.85,
        ];
    }
}

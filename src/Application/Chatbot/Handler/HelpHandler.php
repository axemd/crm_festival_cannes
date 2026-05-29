<?php

namespace App\Application\Chatbot\Handler;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\DTO\ExtractedParameters;
use App\Application\Chatbot\Service\ResponseBuilder;
use App\Domain\Chatbot\Intent\IntentEnum;

class HelpHandler implements IntentHandlerInterface
{
    private const PEDAGOGICAL_RESPONSES = [
        'projection' => "**Qu'est-ce qu'une projection ?**\n\nUne projection est une plage horaire pendant laquelle un film est diffusé dans une salle du Festival de Cannes.\n\nChaque projection possède :\n• Une **heure de début** et une **heure de fin**\n• Un **film** associé\n• Une **salle** de projection\n• Une **date**",

        'planning' => "**Comment fonctionne le planning ?**\n\nLe planning du Festival de Cannes organise les projections par :\n• **Jour** : chaque journée a son programme\n• **Salle** : chaque salle projette plusieurs films\n• **Horaire** : les projections sont réparties tout au long de la journée\n\nVous pouvez me demander le programme d'une journée ou chercher un film spécifique.",

        'capabilities' => "**Que puis-je vous demander ?**\n\nJe peux vous aider à :\n\n**Trouver un film**\n• Par titre : « Où passe le film X ? »\n• Par horaire : « Quel film à 14h ? »\n• Par salle : « Programme salle Debussy »\n• Quand passe le film [nom du film]\n\n**Consulter le programme**\n• Du jour : « Programme d'aujourd'hui »\n• D'une date : « Que voir le 20 mai ? »\n\n**Projections en temps réel**\n• « Que se passe-t-il maintenant ? »\n• « Prochaine projection ? »\n\n**Informations quantitatives**\n• « Combien de films aujourd'hui ? »\n\n**Orientation**\n• « Où aller pour la projection de 18h ? »",

        'default' => null,
    ];

    public function __construct(
        private readonly ResponseBuilder $responseBuilder,
    ) {
    }

    public function getIntent(): IntentEnum
    {
        return IntentEnum::HELP;
    }

    public function getMissingParameters(ExtractedParameters $params): array
    {
        return [];
    }

    public function handle(ExtractedParameters $params): ChatResponse
    {
        $helpType = $this->detectHelpType($params);

        if ('default' !== $helpType && isset(self::PEDAGOGICAL_RESPONSES[$helpType])) {
            $message = self::PEDAGOGICAL_RESPONSES[$helpType];

            return ChatResponse::help($message, []);
        }

        return $this->responseBuilder->buildHelp();
    }

    private function detectHelpType(ExtractedParameters $params): string
    {
        $rawText = $params->rawValues['original_text'] ?? '';
        $rawText = mb_strtolower($rawText);

        if (preg_match('/projection|film\s+(c\'est|definition)/u', $rawText)) {
            return 'projection';
        }

        if (preg_match('/planning|programme\s+fonctionne/u', $rawText)) {
            return 'planning';
        }

        if (preg_match('/puis-je\s+(?:te\s+)?demander|capacités|peux-tu\s+faire/u', $rawText)) {
            return 'capabilities';
        }

        return 'default';
    }
}

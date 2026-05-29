<?php

namespace App\Application\Chatbot\Service;

/**
 * Exception levée quand le serveur d'embeddings Python est indisponible ou retourne une erreur.
 */
class EmbeddingServiceException extends \RuntimeException
{
    public function __construct(string $message = 'Embedding service unavailable', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}


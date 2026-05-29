<?php

namespace App\Application\Chatbot\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Client HTTP pour le serveur d'embeddings Python.
 *
 * Communique avec bin/chatbot/embedding_server.py pour obtenir
 * des vecteurs d'embedding via le modèle Sentence Transformers.
 */
class EmbeddingClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $embeddingServerUrl = 'http://127.0.0.1:5776',
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Obtient l'embedding d'un texte unique.
     *
     * @return float[] Vecteur d'embedding normalisé
     *
     * @throws EmbeddingServiceException Si le serveur est indisponible ou retourne une erreur
     */
    public function getEmbedding(string $text): array
    {
        return $this->getEmbeddings([$text])[0];
    }

    /**
     * Obtient les embeddings de plusieurs textes en un seul appel.
     *
     * @param string[] $texts
     *
     * @return float[][] Tableau de vecteurs d'embedding
     *
     * @throws EmbeddingServiceException
     */
    public function getEmbeddings(array $texts): array
    {
        try {
            $response = $this->httpClient->request('POST', $this->embeddingServerUrl.'/embed', [
                'json' => ['text' => $texts],
                'timeout' => 10,
            ]);

            $data = $response->toArray();

            if (!isset($data['embeddings']) || !\is_array($data['embeddings'])) {
                throw new EmbeddingServiceException('Réponse invalide du serveur d\'embeddings : clé "embeddings" manquante.');
            }

            return $data['embeddings'];
        } catch (ExceptionInterface $e) {
            $this->logger?->warning('[Chatbot] Serveur d\'embeddings indisponible', [
                'url' => $this->embeddingServerUrl,
                'error' => $e->getMessage(),
            ]);

            throw new EmbeddingServiceException(
                'Serveur d\'embeddings indisponible : '.$e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Vérifie que le serveur d'embeddings est accessible.
     */
    public function isAvailable(): bool
    {
        try {
            $response = $this->httpClient->request('GET', $this->embeddingServerUrl.'/health', [
                'timeout' => 2,
            ]);

            return 200 === $response->getStatusCode();
        } catch (\Throwable) {
            return false;
        }
    }
}


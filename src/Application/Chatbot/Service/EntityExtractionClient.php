<?php

namespace App\Application\Chatbot\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class EntityExtractionClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $embeddingServerUrl = 'http://127.0.0.1:5776',
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * @return array{entities?: array<int, array<string, mixed>>, structured?: array<string, mixed>}
     */
    public function extract(string $text): array
    {
        try {
            $response = $this->httpClient->request('POST', $this->embeddingServerUrl . '/extract', [
                'json' => ['text' => $text],
                'timeout' => 8,
            ]);

            $data = $response->toArray();

            if (!\is_array($data)) {
                throw new EmbeddingServiceException('Reponse invalide du service d\'extraction d\'entites.');
            }

            return $data;
        } catch (ExceptionInterface $e) {
            $this->logger?->warning('[Chatbot] Service extraction entites indisponible', [
                'url' => $this->embeddingServerUrl,
                'error' => $e->getMessage(),
            ]);

            throw new EmbeddingServiceException(
                'Service extraction entites indisponible : ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * @param array{films: array<int, string>, locations: array<int, string>} $gazetteer
     */
    public function pushGazetteer(array $gazetteer): void
    {
        try {
            $response = $this->httpClient->request('POST', $this->embeddingServerUrl . '/gazetteer', [
                'json' => $gazetteer,
                'timeout' => 10,
            ]);

            $data = $response->toArray(false);
            if (200 !== $response->getStatusCode() || !\is_array($data)) {
                throw new EmbeddingServiceException('Echec mise a jour gazetteer distant.');
            }
        } catch (ExceptionInterface $e) {
            throw new EmbeddingServiceException(
                'Service gazetteer indisponible : ' . $e->getMessage(),
                previous: $e
            );
        }
    }
}


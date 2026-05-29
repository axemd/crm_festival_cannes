<?php

namespace App\Application\Chatbot\Service;

use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;

class GazetteerSyncService
{
    private const CACHE_KEY = 'chatbot.gazetteer.sync_state';

    public function __construct(
        private readonly ChatbotGazetteerProvider $gazetteerProvider,
        private readonly EntityExtractionClient $entityExtractionClient,
        private readonly CacheItemPoolInterface $cachePool,
        private readonly int $syncTtlSeconds = 300,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function syncIfNeeded(): bool
    {
        $payload = $this->gazetteerProvider->build();
        $hash = sha1((string) json_encode($payload));

        $item = $this->cachePool->getItem(self::CACHE_KEY);
        $state = $item->isHit() && \is_array($item->get())
            ? $item->get()
            : ['hash' => null, 'synced_at' => 0];

        $now = time();
        $isFresh = ($now - (int) ($state['synced_at'] ?? 0)) < max(30, $this->syncTtlSeconds);
        $isSameHash = ($state['hash'] ?? null) === $hash;

        if ($isFresh && $isSameHash) {
            return false;
        }

        try {
            $this->entityExtractionClient->pushGazetteer($payload);
        } catch (\Throwable $e) {
            $this->logger?->warning('[Chatbot] Echec sync gazetteer dynamique', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }

        $item->set([
            'hash' => $hash,
            'synced_at' => $now,
            'films_count' => \count($payload['films']),
            'locations_count' => \count($payload['locations']),
        ]);
        $this->cachePool->save($item);

        $this->logger?->info('[Chatbot] Gazetteer dynamique synchronise', [
            'films_count' => \count($payload['films']),
            'locations_count' => \count($payload['locations']),
        ]);

        return true;
    }
}


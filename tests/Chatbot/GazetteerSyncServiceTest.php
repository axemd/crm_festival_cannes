<?php

namespace App\Tests\Chatbot;

use App\Application\Chatbot\Service\ChatbotGazetteerProvider;
use App\Application\Chatbot\Service\EntityExtractionClient;
use App\Application\Chatbot\Service\GazetteerSyncService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

class GazetteerSyncServiceTest extends TestCase
{
    public function testSyncIsSkippedWhenHashUnchangedAndFresh(): void
    {
        $provider = $this->createMock(ChatbotGazetteerProvider::class);
        $provider->method('build')->willReturn([
            'films' => ['avatar'],
            'locations' => ['debussy'],
        ]);

        $entityClient = $this->createMock(EntityExtractionClient::class);
        $entityClient->expects($this->once())->method('pushGazetteer');

        $cache = new ArrayAdapter();
        $service = new GazetteerSyncService($provider, $entityClient, $cache, 3600);

        $first = $service->syncIfNeeded();
        $second = $service->syncIfNeeded();

        $this->assertTrue($first);
        $this->assertFalse($second);
    }

    public function testSyncRunsAgainWhenHashChanges(): void
    {
        $provider = $this->createMock(ChatbotGazetteerProvider::class);
        $provider->method('build')->willReturnOnConsecutiveCalls(
            ['films' => ['avatar'], 'locations' => ['debussy']],
            ['films' => ['avatar 2'], 'locations' => ['debussy']]
        );

        $entityClient = $this->createMock(EntityExtractionClient::class);
        $entityClient->expects($this->exactly(2))->method('pushGazetteer');

        $cache = new ArrayAdapter();
        $service = new GazetteerSyncService($provider, $entityClient, $cache, 3600);

        $this->assertTrue($service->syncIfNeeded());
        $this->assertTrue($service->syncIfNeeded());
    }
}


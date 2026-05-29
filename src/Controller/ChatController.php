<?php

namespace App\Controller;

use App\Application\Chatbot\ChatbotService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


#[Route('/chatbot', name: 'chatbot_')]
class ChatController extends AbstractController
{
    public function __construct(
        private readonly ChatbotService $chatbotService,
    ) {
    }


    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('chatbot/index.html.twig');
    }


    #[Route('/ask', name: 'ask', methods: ['POST'])]
    public function ask(Request $request): JsonResponse
    {

        $data = json_decode($request->getContent(), true);
        $message = $data['message'] ?? '';

        if (empty(trim($message))) {
            return $this->json([
                'success' => false,
                'error' => 'Le message ne peut pas être vide.',
            ], Response::HTTP_BAD_REQUEST);
        }


        $session = $request->getSession();
        $history = $session->get('chat_history', []);

        $response = $this->chatbotService->process($message, $history);


        if ($response->isSuccess() || 'llm_fallback' === ($response->metadata['type'] ?? '')) {
            $history[] = ['role' => 'user', 'content' => $message];

            $history[] = ['role' => 'assistant', 'content' => $response->message];


            if (count($history) > 10) {
                $history = array_slice($history, -10);
            }
            $session->set('chat_history', $history);
        }

        return $this->json([
            'success' => $response->isSuccess() || 'error' !== $response->type,
            'response' => $response->toArray(),
        ]);
    }


    #[Route('/debug', name: 'debug', methods: ['POST'])]
    public function debug(Request $request): JsonResponse
    {

        if ('dev' !== $this->getParameter('kernel.environment')) {
            return $this->json(['error' => 'Not available in production'], Response::HTTP_FORBIDDEN);
        }

        $data = json_decode($request->getContent(), true);
        $message = $data['message'] ?? '';

        $debugInfo = $this->chatbotService->debug($message);

        return $this->json($debugInfo);
    }


    #[Route('/help', name: 'help', methods: ['GET'])]
    public function help(): JsonResponse
    {
        $response = $this->chatbotService->process('aide');

        return $this->json([
            'success' => true,
            'response' => $response->toArray(),
        ]);
    }
}

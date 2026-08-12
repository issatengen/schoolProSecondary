<?php

namespace App\Controller;

use App\Service\AiService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class AIController extends AbstractController
{
    #[Route('/ai/interface', name: 'app_ai_interface')]
    public function interface(): Response
    {
       return $this->render('ai/index.html.twig', []);
    }

    #[Route('/api/askai', name: 'api_ask', methods: ['GET'])]
    public function ask(Request $request, AiService $aiService): JsonResponse
    {
        $question = $request->query->get('question');
        if (empty($question)) {
            return $this->json(['success' => false, 'error' => 'Question manquante'], 400);
        }

        try {
            $response = $aiService->ask($question);
            return $this->json(['success' => true, 'response' => $response]);
        } catch (\Exception $e) {
            return $this->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }
}

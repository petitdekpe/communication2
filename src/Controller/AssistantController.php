<?php

namespace App\Controller;

use App\Service\Assistant;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

class AssistantController extends AbstractController
{
    private const HISTORY = 9;
    private const MAX_LENGTH = ['user' => 500, 'assistant' => 2000];

    #[Route('/assistant', name: 'app_assistant', methods: ['POST'])]
    public function __invoke(Request $request, Assistant $assistant, RateLimiterFactory $assistantLimiter, RateLimiterFactory $assistantGlobalLimiter): JsonResponse
    {
        if (!$assistant->isEnabled()) {
            throw $this->createNotFoundException();
        }
        // JSON only: another site cannot send it from a visitor's browser without a CORS preflight.
        if ('json' !== $request->getContentTypeFormat()) {
            return $this->json(['error' => 'Format non accepté.'], Response::HTTP_UNSUPPORTED_MEDIA_TYPE);
        }

        $messages = $this->conversation(json_decode($request->getContent(), true)['messages'] ?? null);
        if (!$messages) {
            return $this->json(['error' => 'Question manquante.'], Response::HTTP_BAD_REQUEST);
        }

        // Every answer is billed: limit each visitor, then the whole site.
        if (!$assistantLimiter->create($request->getClientIp() ?? 'unknown')->consume()->isAccepted()
            || !$assistantGlobalLimiter->create('site')->consume()->isAccepted()) {
            return $this->json(['error' => 'Trop de questions pour le moment, veuillez réessayer plus tard.'], Response::HTTP_TOO_MANY_REQUESTS);
        }

        $answer = $assistant->reply($messages);

        return null === $answer
            ? $this->json(['error' => 'L\'assistant est momentanément indisponible. Utilisez la recherche ou la page Contact.'], Response::HTTP_BAD_GATEWAY)
            : $this->json(['answer' => $answer]);
    }

    /** @return list<array{role: string, content: string}> */
    private function conversation(mixed $input): array
    {
        $messages = [];
        foreach (\is_array($input) ? \array_slice($input, -self::HISTORY) : [] as $message) {
            $role = $message['role'] ?? null;
            $content = $message['content'] ?? null;
            if (!\in_array($role, ['user', 'assistant'], true) || !\is_string($content) || '' === trim($content)) {
                continue;
            }
            if (!$messages && 'user' !== $role) {
                continue;
            }
            $messages[] = ['role' => $role, 'content' => mb_substr(trim($content), 0, self::MAX_LENGTH[$role])];
        }

        return $messages && 'user' === end($messages)['role'] ? $messages : [];
    }
}

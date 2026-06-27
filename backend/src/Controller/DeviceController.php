<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api', name: 'api_')]
final class DeviceController extends AbstractController
{
    private array $logs = [];

    private function normalizePayload(Request $request): array
    {
        $payload = json_decode((string) $request->getContent(), true);

        return is_array($payload) ? $payload : [];
    }

    private function buildJsonResponse(array $data, int $status = 200): JsonResponse
    {
        $response = new JsonResponse($data, $status);
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }

    private function requireAuthenticated(Request $request): ?JsonResponse
    {
        $user = $request->getSession()->get('user');
        if (!is_array($user) || empty($user['email'])) {
            return $this->buildJsonResponse(['error' => 'Authentification requise'], 401);
        }

        return null;
    }

    #[Route('/health', name: 'health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return $this->buildJsonResponse([
            'status' => 'ok',
            'service' => 'domo-aldi-backend',
        ]);
    }

    #[Route('/logs', name: 'logs_store', methods: ['POST'])]
    public function storeLog(Request $request): JsonResponse
    {
        $authError = $this->requireAuthenticated($request);
        if ($authError instanceof JsonResponse) {
            return $authError;
        }

        $payload = $this->normalizePayload($request);
        if ($payload === []) {
            return $this->buildJsonResponse(['error' => 'Invalid JSON payload'], 400);
        }

        $deviceId = (string) ($payload['deviceId'] ?? 'unknown-device');
        $temperature = (float) ($payload['temperature'] ?? 0);
        $status = (string) ($payload['status'] ?? 'unknown');

        $entry = [
            'id' => uniqid('log_', true),
            'deviceId' => $deviceId,
            'temperature' => $temperature,
            'status' => $status,
            'timestamp' => (new \DateTimeImmutable('now'))->format(DATE_ATOM),
        ];

        $this->logs[] = $entry;

        return $this->buildJsonResponse([
            'message' => 'Log accepted',
            'entry' => $entry,
        ], 201);
    }

    #[Route('/analytics', name: 'analytics', methods: ['GET'])]
    public function analytics(Request $request): JsonResponse
    {
        $authError = $this->requireAuthenticated($request);
        if ($authError instanceof JsonResponse) {
            return $authError;
        }

        $count = count($this->logs);
        $temperatures = array_column($this->logs, 'temperature');
        $averageTemperature = $count > 0 ? round(array_sum($temperatures) / $count, 2) : 0.0;
        $latest = $this->logs[count($this->logs) - 1] ?? null;

        return $this->buildJsonResponse([
            'totalLogs' => $count,
            'averageTemperature' => $averageTemperature,
            'latestLog' => $latest,
            'devices' => array_values(array_unique(array_column($this->logs, 'deviceId'))),
        ]);
    }

    #[Route('/logs', name: 'logs_list', methods: ['GET'])]
    public function listLogs(Request $request): JsonResponse
    {
        $authError = $this->requireAuthenticated($request);
        if ($authError instanceof JsonResponse) {
            return $authError;
        }

        return $this->buildJsonResponse($this->logs);
    }

    #[Route('/{path}', name: 'options', methods: ['OPTIONS'], defaults: ['path' => null])]
    public function options(): Response
    {
        $response = new Response('', 204);
        $response->headers->set('Allow', 'GET, POST, OPTIONS');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');

        return $response;
    }
}

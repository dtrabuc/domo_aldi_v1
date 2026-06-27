<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class AuthController extends AbstractController
{
    private function normalizePayload(Request $request): array
    {
        $payload = json_decode((string) $request->getContent(), true);

        return is_array($payload) ? $payload : [];
    }

    private function loadCredentials(): array
    {
        $file = dirname(__DIR__, 2) . '/config/credentials.enc.json';

        if (!is_file($file)) {
            return [];
        }

        $cipher = json_decode((string) file_get_contents($file), true);
        if (!is_array($cipher)) {
            return [];
        }

        $iv = $cipher['iv'] ?? '';
        $ciphertext = $cipher['ciphertext'] ?? '';
        $algorithm = $cipher['algorithm'] ?? 'aes-256-cbc';

        if ($iv === '' || $ciphertext === '') {
            return [];
        }

        $passphrase = (string) (getenv('APP_CREDENTIALS_PASSPHRASE') ?: $_ENV['APP_CREDENTIALS_PASSPHRASE'] ?? '');
        if ($passphrase === '') {
            return [];
        }

        $key = hash('sha256', $passphrase, true);
        $decrypted = openssl_decrypt(
            base64_decode($ciphertext, true),
            $algorithm,
            $key,
            OPENSSL_RAW_DATA,
            base64_decode($iv, true)
        );

        if ($decrypted === false) {
            return [];
        }

        $payload = json_decode($decrypted, true);

        return is_array($payload) ? $payload : [];
    }

    private function isCsrfValid(Request $request): bool
    {
        $tokenFromHeader = (string) $request->headers->get('X-CSRF-Token', '');
        $tokenFromBody = (string) ($this->normalizePayload($request)['csrfToken'] ?? '');
        $expectedToken = (string) $request->getSession()->get('_csrf_token', '');

        return $expectedToken !== '' && hash_equals($expectedToken, $tokenFromHeader !== '' ? $tokenFromHeader : $tokenFromBody);
    }

    #[Route('/api/csrf-token', name: 'api_csrf_token', methods: ['GET'])]
    public function csrfToken(Request $request): JsonResponse
    {
        $token = bin2hex(random_bytes(32));
        $request->getSession()->set('_csrf_token', $token);

        return $this->json(['csrfToken' => $token]);
    }

    #[Route('/api/login', name: 'api_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        if (!$this->isCsrfValid($request)) {
            return $this->json(['error' => 'Jeton CSRF invalide'], 403);
        }

        $payload = $this->normalizePayload($request);
        $email = trim((string) ($payload['email'] ?? ''));
        $password = (string) ($payload['password'] ?? '');

        $credentials = $this->loadCredentials();
        $expectedEmail = (string) ($credentials['username'] ?? '');
        $expectedPassword = (string) ($credentials['password'] ?? '');

        if ($email === '' || $password === '' || !hash_equals($expectedEmail, $email) || !hash_equals($expectedPassword, $password)) {
            return $this->json([
                'error' => 'Identifiants invalides',
            ], 401);
        }

        $session = $request->getSession();
        $session->migrate(true);
        $session->set('user', [
            'email' => $email,
            'role' => 'admin',
        ]);

        return $this->json([
            'message' => 'Connexion réussie',
            'user' => [
                'email' => $email,
                'role' => 'admin',
            ],
        ]);
    }

    #[Route('/api/me', name: 'api_me', methods: ['GET'])]
    public function me(Request $request): JsonResponse
    {
        $user = $request->getSession()->get('user');

        if (!is_array($user) || empty($user['email'])) {
            return $this->json(['authenticated' => false], 401);
        }

        return $this->json([
            'authenticated' => true,
            'user' => $user,
        ]);
    }

    #[Route('/api/logout', name: 'api_logout', methods: ['POST'])]
    public function logout(Request $request): JsonResponse
    {
        if (!$this->isCsrfValid($request)) {
            return $this->json(['error' => 'Jeton CSRF invalide'], 403);
        }

        $session = $request->getSession();
        $session->clear();
        $session->invalidate();

        return $this->json([
            'message' => 'Déconnecté',
        ]);
    }
}

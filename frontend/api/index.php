<?php

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function readJsonBody(): array
{
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);

    return is_array($decoded) ? $decoded : [];
}

function getSecret(): string
{
    return (string) (getenv('APP_SECRET') ?: $_ENV['APP_SECRET'] ?? 'domo-aldi-dev-secret');
}

function getAdminCredentials(): array
{
    $username = (string) (getenv('APP_ADMIN_USERNAME') ?: $_ENV['APP_ADMIN_USERNAME'] ?? 'dylantrabuc32');
    $password = (string) (getenv('APP_ADMIN_PASSWORD') ?: $_ENV['APP_ADMIN_PASSWORD'] ?? 'azerty1234@');

    return ['username' => $username, 'password' => $password];
}

function signPayload(array $data, string $secret): string
{
    $payload = base64_encode(json_encode($data));
    $signature = hash_hmac('sha256', $payload, $secret);

    return $payload . '.' . $signature;
}

function verifySignedPayload(string $value, string $secret): ?array
{
    if ($value === '') {
        return null;
    }

    [$payload, $signature] = array_pad(explode('.', $value, 2), 2, '');
    if ($signature === '' || !hash_equals(hash_hmac('sha256', $payload, $secret), $signature)) {
        return null;
    }

    $decoded = json_decode(base64_decode($payload, true), true);

    return is_array($decoded) ? $decoded : null;
}

function setSessionCookie(array $user, string $secret): void
{
    $value = signPayload($user, $secret);
    setcookie('domo_session', $value, 0, '/', '', false, true);
}

function clearSessionCookie(): void
{
    setcookie('domo_session', '', 1, '/', '', false, true);
}

function getSessionUser(): ?array
{
    $sessionCookie = $_COOKIE['domo_session'] ?? '';

    return verifySignedPayload($sessionCookie, getSecret());
}

function checkCsrf(string $expectedToken): bool
{
    $tokenFromCookie = (string) ($_COOKIE['domo_csrf'] ?? '');
    $tokenFromHeader = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $tokenFromBody = (string) (readJsonBody()['csrfToken'] ?? '');

    $provided = $tokenFromHeader !== '' ? $tokenFromHeader : $tokenFromBody;

    return $expectedToken !== '' && hash_equals($expectedToken, $provided) && hash_equals($expectedToken, $tokenFromCookie);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$path = preg_replace('#/+$#', '', $path) ?: '/';
$segments = array_values(array_filter(explode('/', $path), 'strlen'));
$route = $segments[1] ?? 'health';

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($route === 'csrf-token' && $method === 'GET') {
    $token = bin2hex(random_bytes(16));
    setcookie('domo_csrf', $token, 0, '/', '', false, true);
    jsonResponse(['csrfToken' => $token]);
}

if ($route === 'health' && $method === 'GET') {
    jsonResponse(['status' => 'ok', 'service' => 'domo-aldi-backend']);
}

if ($route === 'login' && $method === 'POST') {
    $payload = readJsonBody();
    $email = trim((string) ($payload['email'] ?? ''));
    $password = (string) ($payload['password'] ?? '');
    $csrfToken = (string) ($payload['csrfToken'] ?? '');

    if ($csrfToken === '' || !checkCsrf($csrfToken)) {
        jsonResponse(['error' => 'Jeton CSRF invalide'], 403);
    }

    $credentials = getAdminCredentials();
    if ($email === '' || $password === '' || $email !== $credentials['username'] || $password !== $credentials['password']) {
        jsonResponse(['error' => 'Identifiants invalides'], 401);
    }

    $user = ['email' => $email, 'role' => 'admin'];
    setSessionCookie($user, getSecret());
    jsonResponse(['message' => 'Connexion réussie', 'user' => $user]);
}

if ($route === 'me' && $method === 'GET') {
    $user = getSessionUser();
    if (!$user || empty($user['email'])) {
        jsonResponse(['authenticated' => false], 401);
    }

    jsonResponse(['authenticated' => true, 'user' => $user]);
}

if ($route === 'logout' && $method === 'POST') {
    $payload = readJsonBody();
    $csrfToken = (string) ($payload['csrfToken'] ?? '');

    if ($csrfToken === '' || !checkCsrf($csrfToken)) {
        jsonResponse(['error' => 'Jeton CSRF invalide'], 403);
    }

    clearSessionCookie();
    jsonResponse(['message' => 'Déconnecté']);
}

if ($route === 'analytics' && $method === 'GET') {
    $user = getSessionUser();
    if (!$user || empty($user['email'])) {
        jsonResponse(['error' => 'Authentification requise'], 401);
    }

    jsonResponse(['totalLogs' => 0, 'averageTemperature' => 0, 'latestLog' => null, 'devices' => []]);
}

if ($route === 'logs' && in_array($method, ['GET', 'POST'], true)) {
    $user = getSessionUser();
    if (!$user || empty($user['email'])) {
        jsonResponse(['error' => 'Authentification requise'], 401);
    }

    if ($method === 'POST') {
        $payload = readJsonBody();
        jsonResponse(['message' => 'Log reçu', 'payload' => $payload], 201);
    }

    jsonResponse([]);
}

jsonResponse(['error' => 'Route introuvable'], 404);

<?php
declare(strict_types=1);
require __DIR__ . '/../src/Club.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function reply(mixed $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    exit;
}

function body(): array
{
    if (!str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
        throw new ApiError(415, 'Send application/json.');
    }
    $raw = file_get_contents('php://input', false, null, 0, 8193);
    if ($raw === false || strlen($raw) > 8192) {
        throw new ApiError(413, 'Request body is too large.');
    }
    try {
        $json = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new ApiError(400, 'Invalid JSON.');
    }
    if (!is_array($json)) {
        throw new ApiError(400, 'Expected a JSON object.');
    }
    return $json;
}

function idField(array $data, string $key): int
{
    $id = $data[$key] ?? null;
    if (!is_int($id) || $id < 1) {
        throw new ApiError(422, "$key must be a positive integer.");
    }
    return $id;
}

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $route = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $storage = __DIR__ . '/../storage';
    if (!is_dir($storage) && !mkdir($storage, 0770, true) && !is_dir($storage)) {
        throw new RuntimeException('Storage directory is not writable.');
    }
    $club = Club::open($storage . '/club.sqlite');

    if ($method === 'GET') {
        switch ($route) {
            case '/api/dashboard': reply($club->dashboard());
            case '/api/members': reply($club->members());
            case '/api/stations': reply($club->stations());
            case '/api/sessions': reply($club->sessions());
        }
    }
    if ($method === 'POST' && $route === '/api/members') {
        $data = body();
        if (!is_string($data['name'] ?? null) || !is_string($data['email'] ?? null)) {
            throw new ApiError(422, 'Name and email are required.');
        }
        reply($club->addMember($data['name'], $data['email']), 201);
    }
    if ($method === 'POST' && $route === '/api/sessions') {
        $data = body();
        reply($club->startSession(idField($data, 'member_id'), idField($data, 'station_id')), 201);
    }
    if ($method === 'POST' && preg_match('#^/api/sessions/([1-9][0-9]*)/end$#', $route, $match)) {
        body();
        reply($club->endSession((int) $match[1]));
    }
    throw new ApiError(404, 'Endpoint not found.');
} catch (ApiError $e) {
    reply(['error' => $e->getMessage()], $e->status);
} catch (Throwable $e) {
    error_log((string) $e);
    reply(['error' => 'Unexpected server error.'], 500);
}

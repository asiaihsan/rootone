<?php

// A tiny fake Rootone API for CliTest, run with "php -S". It writes every request
// to the file in FAKE_API_LOG, so the test can check what the CLI sent.

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? null;

file_put_contents(getenv('FAKE_API_LOG'), json_encode(['path' => $path, 'query' => $_GET, 'auth' => $auth])."\n", FILE_APPEND);

[$status, $body] = match ($path) {
    '/api/v1/systems/demo/export' => [200, ":root {\n  --primary: #1E3A5F;\n}\n"],
    '/api/v1/systems/private/export' => $auth === 'Bearer good-token'
        ? [200, '{"primary": "#000000"}']
        : [401, '{"message": "Unauthenticated."}'],
    '/api/v1/systems/demo/export-bad' => [422, '{"message": "The selected format is invalid.", "errors": {"format": ["The selected format is invalid."]}}'],
    default => [404, '{"message": "Resource not found."}'],
};

http_response_code($status);
header('Content-Type: '.($status === 200 ? 'text/plain' : 'application/json'));
echo $body;

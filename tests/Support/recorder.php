<?php

$dir = getenv('AIRBOX_RECORD_DIR');
$entry = [
    'method' => $_SERVER['REQUEST_METHOD'],
    'path' => parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH),
    'headers' => getallheaders(),
    'body' => json_decode(file_get_contents('php://input'), true),
];
file_put_contents($dir.'/requests.jsonl', json_encode($entry)."\n", FILE_APPEND);

header('Content-Type: application/json');

if (is_file($dir.'/fail')) {
    http_response_code(422);
    echo json_encode(['error' => ['code' => 'outside_window', 'message' => 'Outside the window.']]);

    return;
}

http_response_code(202);
echo json_encode(['id' => 'msg_1', 'status' => 'queued']);

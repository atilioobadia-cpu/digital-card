<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$body = Aatl\Http::requestBody();
echo json_encode(['body' => $body, 'content_type' => $_SERVER['CONTENT_TYPE'] ?? null, 'raw' => file_get_contents('php://input')]);

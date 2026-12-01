<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
http_response_code(200);
echo json_encode([
    'status' => 'ok',
    'service' => 'mavi-tcc',
    'timestamp' => gmdate('c')
]);

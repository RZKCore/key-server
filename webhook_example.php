<?php
declare(strict_types=1);

/**
 * Exemplo de Webhook para gerar key automaticamente apos pagamento aprovado
 * (Mercado Pago / WooCommerce / Gateway PIX).
 */

$apiUrl   = 'https://rzkstore.rzkcine.online/api_admin.php';
$apiToken = 'COLE_AQUI_SEU_API_TOKEN';

// Exemplo: dados recebidos do seu gateway de pagamento
$payload = json_decode((string) file_get_contents('php://input'), true) ?: [];
$status  = $payload['status'] ?? '';

if ($status !== 'approved') {
    http_response_code(200);
    echo json_encode(['ignored' => true]);
    exit;
}

$ch = curl_init($apiUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiToken,
    ],
    CURLOPT_POSTFIELDS     => json_encode([
        'action'        => 'create',
        'license_limit' => 1,
        'days'          => 365, // 0 = vitalicia
    ]),
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

http_response_code($httpCode ?: 200);
header('Content-Type: application/json; charset=utf-8');
echo $response ?: json_encode(['ok' => false]);

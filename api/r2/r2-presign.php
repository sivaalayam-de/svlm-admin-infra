<?php
require __DIR__ . '/../../../vendor/autoload.php';


use Aws\S3\S3Client;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$accountId = getenv('R2_ACCOUNT_ID');
$accessKey = getenv('R2_ACCESS_KEY_ID');
$secretKey = getenv('R2_SECRET_ACCESS_KEY');
$bucket    = getenv('R2_BUCKET');

if (!$accountId || !$accessKey || !$secretKey || !$bucket) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'R2 env not configured']);
  exit;
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];

$filename = basename($body['filename'] ?? '');
$contentType = strtolower(trim($body['contentType'] ?? ''));

$allowed = [
  'image/jpeg' => 'jpg',
  'image/png'  => 'png',
  'image/webp' => 'webp'
];

if (!$filename || !isset($allowed[$contentType])) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'Invalid filename or contentType']);
  exit;
}

$uuid = bin2hex(random_bytes(16));
$key = "temp/{$uuid}." . $allowed[$contentType];

$s3 = new S3Client([
  'version' => 'latest',
  'region'  => 'auto',
  'endpoint' => "https://{$accountId}.r2.cloudflarestorage.com",
  'use_path_style_endpoint' => true,
  'credentials' => [
    'key' => $accessKey,
    'secret' => $secretKey
  ],
]);

$cmd = $s3->getCommand('PutObject', [
  'Bucket' => $bucket,
  'Key' => $key,
  'ContentType' => $contentType
]);

$req = $s3->createPresignedRequest($cmd, '+10 minutes');

echo json_encode([
  'ok' => true,
  'tempKey' => $key,
  'uploadUrl' => (string)$req->getUri(),
  'requiredHeaders' => [
    'Content-Type' => $contentType
  ]
]);

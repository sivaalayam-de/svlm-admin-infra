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

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$tempKey = $body['tempKey'] ?? '';

if (!$tempKey || strpos($tempKey, 'temp/') !== 0) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'Invalid tempKey']);
  exit;
}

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

// ensure exists
$s3->headObject(['Bucket' => $bucket, 'Key' => $tempKey]);

$ext = pathinfo($tempKey, PATHINFO_EXTENSION) ?: 'bin';
$yyyy = gmdate('Y');
$mm = gmdate('m');
$newKey = "permanent/{$yyyy}/{$mm}/" . bin2hex(random_bytes(16)) . ".{$ext}";

$s3->copyObject([
  'Bucket' => $bucket,
  'Key' => $newKey,
  'CopySource' => "{$bucket}/{$tempKey}"
]);

$s3->deleteObject([
  'Bucket' => $bucket,
  'Key' => $tempKey
]);

echo json_encode([
  'ok' => true,
  'permanentKey' => $newKey
]);

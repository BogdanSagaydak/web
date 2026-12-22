<?php
declare(strict_types=1);

function uploadToNeonStorage(string $localFilePath, string $objectKey, string $contentType): string
{
    $endpoint = rtrim((string)(getenv('AWS_ENDPOINT_URL_S3') ?: ''), '/');
    $accessKey = (string)(getenv('AWS_ACCESS_KEY_ID') ?: '');
    $secretKey = (string)(getenv('AWS_SECRET_ACCESS_KEY') ?: '');
    $region = (string)(getenv('AWS_REGION') ?: 'eu-central-1');
    $bucket = trim((string)(getenv('S3_BUCKET') ?: 'uploads'), '/');

    if ($endpoint === '' || $accessKey === '' || $secretKey === '') {
        throw new RuntimeException('Не задано змінні S3/Neon Object Storage.');
    }

    $body = file_get_contents($localFilePath);
    if ($body === false) {
        throw new RuntimeException('Не вдалося прочитати тимчасовий файл.');
    }

    $objectKey = ltrim($objectKey, '/');
    $canonicalUri = '/' . rawurlencode($bucket) . '/' . str_replace('%2F', '/', rawurlencode($objectKey));
    $url = $endpoint . $canonicalUri;

//--------------Формування цифрового підписи----------------------------------------

    $host = (string)(parse_url($endpoint, PHP_URL_HOST) ?: '');
    $amzDate = gmdate('Ymd\THis\Z');
    $dateStamp = gmdate('Ymd');
    $payloadHash = hash('sha256', $body);

    $canonicalHeaders = "host:{$host}\n"
        . "x-amz-content-sha256:{$payloadHash}\n"
        . "x-amz-date:{$amzDate}\n";
    $signedHeaders = 'host;x-amz-content-sha256;x-amz-date';

    $canonicalRequest = implode("\n", [
        'PUT',
        $canonicalUri,
        '', // canonical query string
        $canonicalHeaders,
        $signedHeaders,
        $payloadHash,
    ]);

    $credentialScope = "{$dateStamp}/{$region}/s3/aws4_request";
    $stringToSign = implode("\n", [
        'AWS4-HMAC-SHA256',
        $amzDate,
        $credentialScope,
        hash('sha256', $canonicalRequest),
    ]);

    $kDate = hash_hmac('sha256', $dateStamp, 'AWS4' . $secretKey, true);
    $kRegion = hash_hmac('sha256', $region, $kDate, true);
    $kService = hash_hmac('sha256', 's3', $kRegion, true);
    $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
    $signature = hash_hmac('sha256', $stringToSign, $kSigning);

    $authorization = "AWS4-HMAC-SHA256 Credential={$accessKey}/{$credentialScope}, "
        . "SignedHeaders={$signedHeaders}, Signature={$signature}";

//-----------------------------------------------------------------------------------

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => 'PUT',
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            "Host: {$host}",
            "x-amz-content-sha256: {$payloadHash}",
            "x-amz-date: {$amzDate}",
            "Content-Type: {$contentType}",
            "Authorization: {$authorization}",
        ],
    ]);

    $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($response === false || $status < 200 || $status >= 300) {
        throw new RuntimeException("Помилка завантаження в S3 (HTTP {$status}): {$curlErr} {$response}");
    }

    return $url;
}

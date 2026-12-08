<?php
/**
 * 社保参保信息核验（合作方网关对接）
 */

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$url = isset($_GET['url']) ? (string)$_GET['url'] : '';

if ($url === '') {
    json_out([
        'bridge' => 'byhr.ssrf.social_verify',
        'error'  => '缺少核验地址 url',
    ], 400);
}

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => 0,
    CURLOPT_TIMEOUT        => 10,
]);

$body = curl_exec($ch);
$statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
$error = curl_error($ch);
curl_close($ch);

if ($body === false) {
    $body = '';
}

json_out([
    'bridge'       => 'byhr.ssrf.social_verify',
    'url'          => $url,
    'status_code'  => $statusCode,
    'content_type' => $contentType,
    'body'         => mb_substr($body, 0, 4000),
    'error'        => $error,
]);

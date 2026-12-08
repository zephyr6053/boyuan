<?php
/**
 * 合同扫描件上传（劳动合同电子归档）
 */

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (!isset($_FILES['scan']) || !is_array($_FILES['scan'])) {
    json_out([
        'bridge' => 'byhr.upload.scan',
        'error'  => '未接收到扫描件字段 scan',
    ], 400);
}

$file = $_FILES['scan'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    json_out([
        'bridge' => 'byhr.upload.scan',
        'error'  => '文件上传失败，错误码 ' . ($file['error'] ?? -1),
    ], 400);
}

$allowTypes = ['image/jpeg', 'image/png', 'application/pdf'];
$clientType = (string)($file['type'] ?? '');

if (!in_array($clientType, $allowTypes, true)) {
    json_out([
        'bridge'      => 'byhr.upload.scan',
        'error'       => '扫描件格式不受支持，仅接受 JPG / PNG / PDF',
        'client_type' => $clientType,
    ], 415);
}

$target = DOC_ROOT . '/uploads/' . $file['name'];
$moved = move_uploaded_file($file['tmp_name'], $target);

json_out([
    'bridge'      => 'byhr.upload.scan',
    'url'         => '/uploads/' . $file['name'],
    'filename'    => $file['name'],
    'size'        => $file['size'],
    'client_type' => $clientType,
    'saved'       => (bool)$moved,
]);

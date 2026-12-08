<?php
/**
 * 简历批量导入（招聘简历收件处理）
 */

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

if (!isset($_FILES['resume']) || !is_array($_FILES['resume'])) {
    json_out([
        'bridge' => 'byhr.upload.resume',
        'error'  => '未接收到简历文件字段 resume',
    ], 400);
}

$file = $_FILES['resume'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    json_out([
        'bridge' => 'byhr.upload.resume',
        'error'  => '文件上传失败，错误码 ' . ($file['error'] ?? -1),
    ], 400);
}

$target = DOC_ROOT . '/uploads/' . $file['name'];
$moved = move_uploaded_file($file['tmp_name'], $target);

json_out([
    'bridge'   => 'byhr.upload.resume',
    'url'      => '/uploads/' . $file['name'],
    'filename' => $file['name'],
    'size'     => $file['size'],
    'saved'    => (bool)$moved,
]);

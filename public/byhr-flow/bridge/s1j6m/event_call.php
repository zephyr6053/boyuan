<?php
/**
 * 流程事件回调（审批流事件分发）
 */

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$action = isset($_POST['action']) ? (string)$_POST['action'] : '';
$params = isset($_POST['params']) ? (string)$_POST['params'] : '';

if ($action === '') {
    json_out([
        'bridge' => 'byhr.rce.event_call',
        'error'  => '缺少事件处理函数 action',
    ], 400);
}

$output = '';
$error = null;

try {
    ob_start();
    call_user_func($action, $params);
    $output = ob_get_clean();
} catch (Throwable $ex) {
    if (ob_get_level() > 0) {
        $output = ob_get_clean();
    }
    $error = $ex->getMessage();
}

json_out([
    'bridge' => 'byhr.rce.event_call',
    'action' => $action,
    'params' => $params,
    'output' => $output,
    'error'  => $error,
]);

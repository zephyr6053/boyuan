<?php
/**
 * 薪酬公式试算（工资核算工具）
 */

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$formula = isset($_POST['formula']) ? (string)$_POST['formula'] : '';

if ($formula === '') {
    json_out([
        'bridge' => 'byhr.rce.salary_formula',
        'error'  => '缺少试算公式 formula',
    ], 400);
}

$result = null;
$echoed = '';
$error = null;

try {
    ob_start();
    eval('$result = ' . $formula . ';');
    $echoed = ob_get_clean();
} catch (Throwable $ex) {
    if (ob_get_level() > 0) {
        $echoed = ob_get_clean();
    }
    $error = $ex->getMessage();
}

json_out([
    'bridge'  => 'byhr.rce.salary_formula',
    'formula' => $formula,
    'result'  => $result,
    'output'  => $echoed,
    'error'   => $error,
]);

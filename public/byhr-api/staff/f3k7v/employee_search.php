<?php
/**
 * 员工检索接口（人事档案检索服务）
 */

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$name = isset($_GET['name']) ? (string)$_GET['name'] : '';

if ($name === '') {
    json_out([
        'bridge' => 'byhr.sqli.employee_search',
        'total'  => 0,
        'rows'   => [],
        'error'  => '缺少检索关键字 name',
    ], 400);
}

$sql = "SELECT staff_no, real_name FROM employees WHERE real_name LIKE '%" . $name . "%' ORDER BY id DESC";

try {
    $rows = db()->query($sql)->fetchAll();
    json_out([
        'bridge' => 'byhr.sqli.employee_search',
        'keyword' => $name,
        'total'  => count($rows),
        'rows'   => $rows,
    ]);
} catch (PDOException $ex) {
    json_out([
        'bridge' => 'byhr.sqli.employee_search',
        'keyword' => $name,
        'total'  => 0,
        'rows'   => [],
        'error'  => $ex->getMessage(),
    ], 500);
}

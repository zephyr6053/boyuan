<?php
/**
 * 薪酬查询接口（月度工资发放查询）
 */

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$month = isset($_GET['month']) ? (string)$_GET['month'] : '';

if ($month === '') {
    json_out([
        'bridge' => 'byhr.sqli.salary_query',
        'total'  => 0,
        'rows'   => [],
        'error'  => '缺少查询月份 month',
    ], 400);
}

$sql = "SELECT staff_no, net_pay FROM payroll WHERE pay_month = '" . $month . "'";

try {
    $rows = db()->query($sql)->fetchAll();
    json_out([
        'bridge' => 'byhr.sqli.salary_query',
        'month'  => $month,
        'total'  => count($rows),
        'rows'   => $rows,
    ]);
} catch (PDOException $ex) {
    json_out([
        'bridge' => 'byhr.sqli.salary_query',
        'month'  => $month,
        'total'  => 0,
        'rows'   => [],
        'error'  => $ex->getMessage(),
    ], 500);
}

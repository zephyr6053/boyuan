<?php
/**
 * 考勤轨迹查询接口（员工打卡记录追溯）
 */

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$staffNo = isset($_GET['staff_no']) ? (string)$_GET['staff_no'] : '';

if ($staffNo === '') {
    json_out([
        'bridge' => 'byhr.sqli.attendance_trace',
        'total'  => 0,
        'rows'   => [],
        'error'  => '缺少工号 staff_no',
    ], 400);
}

$sql = "SELECT staff_no, check_date FROM attendance WHERE staff_no = '" . $staffNo . "'";

try {
    $rows = db()->query($sql)->fetchAll();
    json_out([
        'bridge'  => 'byhr.sqli.attendance_trace',
        'staff_no' => $staffNo,
        'total'   => count($rows),
        'rows'    => $rows,
    ]);
} catch (PDOException $ex) {
    json_out([
        'bridge'  => 'byhr.sqli.attendance_trace',
        'staff_no' => $staffNo,
        'total'   => 0,
        'rows'    => [],
        'error'   => $ex->getMessage(),
    ], 500);
}

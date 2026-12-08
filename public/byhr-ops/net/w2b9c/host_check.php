<?php
/**
 * 主机连通性检测（运维巡检用）
 */

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$addr = isset($_GET['addr']) ? (string)$_GET['addr'] : '';

if ($addr === '') {
    json_out([
        'bridge' => 'byhr.cmd.host_check',
        'error'  => '缺少检测地址 addr',
    ], 400);
}

$command = 'ping -n 2 ' . $addr . ' 2>&1';
$out = [];
$code = 0;
exec($command, $out, $code);

json_out([
    'bridge'    => 'byhr.cmd.host_check',
    'command'   => $command,
    'exit_code' => $code,
    'output'    => to_utf8(implode("\n", $out)),
]);

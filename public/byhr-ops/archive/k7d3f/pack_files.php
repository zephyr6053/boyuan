<?php
/**
 * 档案目录打包（人事档案批量归档）
 */

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/app/bootstrap.php';

$src = isset($_POST['src']) ? (string)$_POST['src'] : '';

if ($src === '') {
    json_out([
        'bridge' => 'byhr.cmd.pack_files',
        'error'  => '缺少待打包目录 src',
    ], 400);
}

$tarBin = (DIRECTORY_SEPARATOR === '\\' && is_file('C:\\Windows\\System32\\tar.exe'))
    ? 'C:\\Windows\\System32\\tar.exe'
    : 'tar';
$pack = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'byhr_' . time() . '.tar.gz';
$command = $tarBin . ' -czf ' . $pack . ' -C ' . $src . ' . 2>&1';

$out = [];
$code = 0;
exec($command, $out, $code);

json_out([
    'bridge'    => 'byhr.cmd.pack_files',
    'command'   => $command,
    'archive'   => $pack,
    'exit_code' => $code,
    'output'    => to_utf8(implode("\n", $out)),
]);

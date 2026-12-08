<?php
/**
 * 博远人事管理平台 - 应用启动引导
 * 统一会话、常量、数据库与辅助函数入口
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    session_name('BYHRSESSID');
    session_start();
}

define('APP_ROOT', dirname(__DIR__));
define('DOC_ROOT', APP_ROOT . '/public');
define('DB_PATH', APP_ROOT . '/data/byhr.db');

date_default_timezone_set('Asia/Shanghai');
mb_internal_encoding('UTF-8');

require_once APP_ROOT . '/app/db.php';
require_once APP_ROOT . '/app/auth.php';

/**
 * HTML 输出转义
 */
function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/**
 * 输出 JSON 并终止请求
 */
function json_out(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/**
 * 将命令行输出统一转换为 UTF-8
 */
function to_utf8(string $s): string
{
    if ($s === '' || mb_check_encoding($s, 'UTF-8')) {
        return $s;
    }
    $converted = @mb_convert_encoding($s, 'UTF-8', 'GBK');
    return is_string($converted) ? $converted : $s;
}

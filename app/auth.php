<?php
/**
 * 博远人事管理平台 - 认证与 CSRF
 */

declare(strict_types=1);

function is_logged_in(): bool
{
    return isset($_SESSION['uid']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: /index.php');
        exit;
    }
}

function current_user(): array
{
    return [
        'uid'          => $_SESSION['uid'] ?? 0,
        'username'     => $_SESSION['username'] ?? '',
        'display_name' => $_SESSION['display_name'] ?? '',
        'role'         => $_SESSION['role'] ?? '',
    ];
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['_csrf'];
}

function check_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(400);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="zh-CN"><meta charset="utf-8"><title>请求校验失败</title>'
            . '<body style="font-family:sans-serif;padding:48px;color:#3c3a7a">'
            . '<h2>请求校验失败</h2><p>页面令牌已过期，请返回重新提交。</p>'
            . '<p><a href="/dashboard.php">返回工作台</a></p></body></html>';
        exit;
    }
}

function attempt_login(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT id, username, password, display_name, role FROM users WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();
    if (!$user) {
        return false;
    }
    if (!password_verify($password, $user['password'])) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['display_name'] = $user['display_name'];
    $_SESSION['role'] = $user['role'];
    return true;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
    }
    session_destroy();
}

/**
 * 分页参数归一化
 */
function page_no(): int
{
    $p = (int)($_GET['page'] ?? 1);
    return $p < 1 ? 1 : $p;
}

function page_size(): int
{
    return 10;
}

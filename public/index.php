<?php
/**
 * 博远人事管理平台 - 登录页
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

if (is_logged_in()) {
    header('Location: /dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        $error = '请输入账号与口令';
    } elseif (attempt_login($username, $password)) {
        header('Location: /dashboard.php');
        exit;
    } else {
        $error = '账号或口令不正确，请重新输入';
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>登录 - 博远人事管理平台</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="login-side">
      <div class="mark">博</div>
      <h1>博远人事管理平台</h1>
      <p>员工档案、薪酬核算、考勤统计、招聘进度、假勤审批与社保公积金的一体化管理。</p>
      <p>面向人力资源部、财务部与各业务部门负责人使用。</p>
      <div class="meta">
        无锡博远人力资源服务有限公司<br>
        系统版本 3.2.1 · 数据自 2025 年 11 月起归集
      </div>
    </div>
    <div class="login-form">
      <h2>账号登录</h2>
      <p class="sub">请使用公司分配的邮箱账号进入系统</p>
      <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>
      <form method="post" action="/index.php" autocomplete="off">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <label>
          <span>登录账号</span>
          <input type="text" name="username" value="<?= e($username) ?>" placeholder="name@boyuan-hr.cn" required>
        </label>
        <label>
          <span>登录口令</span>
          <input type="password" name="password" placeholder="请输入登录口令" required>
        </label>
        <button type="submit">登 录</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>

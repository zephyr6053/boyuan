<?php
/**
 * 博远人事管理平台 - 页面框架
 */

declare(strict_types=1);

/**
 * 输出页头
 *
 * @param string $title     页面标题
 * @param string $active    当前导航标识
 */
function render_header(string $title, string $active = ''): void
{
    $user = current_user();
    $nav = [
        'dashboard'    => ['工作台', '/dashboard.php'],
        'employees'    => ['员工档案', '/employees.php'],
        'payroll'      => ['薪酬管理', '/payroll.php'],
        'attendance'   => ['考勤管理', '/attendance.php'],
        'recruitment'  => ['招聘管理', '/recruitment.php'],
        'leave'        => ['假勤审批', '/leave.php'],
        'insurance'    => ['社保公积金', '/insurance.php'],
        'settings'     => ['系统设置', '/settings.php'],
    ];
    ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> - 博远人事管理平台</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <div class="brand">
      <span class="brand-mark">博</span>
      <div class="brand-text">
        <strong>博远人事</strong>
        <small>HR Management</small>
      </div>
    </div>
    <nav class="nav">
      <?php foreach ($nav as $key => $item): ?>
        <a class="nav-item<?= $active === $key ? ' is-active' : '' ?>" href="<?= e($item[1]) ?>"><?= e($item[0]) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <div class="foot-label">当前账号</div>
      <div class="foot-user"><?= e($user['display_name']) ?></div>
      <div class="foot-role"><?= e($user['role']) ?></div>
      <a class="btn-ghost" href="/logout.php">退出登录</a>
    </div>
  </aside>
  <main class="main">
    <header class="topbar">
      <h1><?= e($title) ?></h1>
      <div class="topbar-right">
        <span class="chip">无锡博远人力资源服务有限公司</span>
        <span class="topbar-date"><?= e(date('Y-m-d H:i')) ?></span>
      </div>
    </header>
    <div class="content">
<?php
}

/**
 * 输出页脚
 */
function render_footer(): void
{
    ?>
    </div>
    <footer class="page-foot">
      <span>博远人事管理平台 · 无锡博远人力资源服务有限公司</span>
      <span>企业内部系统 · 请妥善保管账号</span>
    </footer>
  </main>
</div>
</body>
</html>
<?php
}

/**
 * 渲染筛选栏中的输入控件片段
 */
function filter_field(string $label, string $name, string $value = '', string $placeholder = ''): string
{
    return '<label class="field"><span>' . e($label) . '</span>'
        . '<input type="text" name="' . e($name) . '" value="' . e($value) . '" placeholder="' . e($placeholder) . '"></label>';
}

/**
 * 渲染分页条
 */
function render_pager(int $page, int $total, int $size, array $query = []): void
{
    $pages = max(1, (int)ceil($total / $size));
    if ($pages <= 1) {
        return;
    }
    $build = function (int $p) use ($query): string {
        $query['page'] = $p;
        return '?' . http_build_query($query);
    };
    echo '<div class="pager">';
    echo '<span class="pager-info">共 ' . $total . ' 条 / ' . $pages . ' 页</span>';
    if ($page > 1) {
        echo '<a href="' . e($build($page - 1)) . '">上一页</a>';
    }
    for ($i = 1; $i <= $pages; $i++) {
        if ($i === $page) {
            echo '<span class="is-current">' . $i . '</span>';
        } else {
            echo '<a href="' . e($build($i)) . '">' . $i . '</a>';
        }
    }
    if ($page < $pages) {
        echo '<a href="' . e($build($page + 1)) . '">下一页</a>';
    }
    echo '</div>';
}

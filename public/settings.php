<?php
/**
 * 博远人事管理平台 - 系统设置
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_login();
require_once APP_ROOT . '/app/layout.php';

$pdo = db();
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $key = trim((string)($_POST['item_key'] ?? ''));
    $value = trim((string)($_POST['item_value'] ?? ''));

    if ($key === '') {
        $message = '参数项不能为空';
        $messageType = 'error';
    } else {
        $upd = $pdo->prepare('UPDATE settings SET item_value = :v, updated_at = :t WHERE item_key = :k');
        $upd->execute([':v' => $value, ':t' => date('Y-m-d H:i:s'), ':k' => $key]);
        if ($upd->rowCount() > 0) {
            $message = '参数已更新';
            $messageType = 'ok';
        } else {
            $message = '未找到该参数项，或数值未发生变化';
            $messageType = 'error';
        }
    }
}

$settings = $pdo->query('SELECT item_key, item_value, description, updated_at FROM settings ORDER BY id')->fetchAll();
$users = $pdo->query('SELECT id, username, display_name, role, created_at FROM users ORDER BY id')->fetchAll();
$empCount = (int)$pdo->query('SELECT COUNT(*) FROM employees')->fetchColumn();
$payCount = (int)$pdo->query('SELECT COUNT(*) FROM payroll')->fetchColumn();

render_header('系统设置', 'settings');
?>
<?php if ($message !== ''): ?>
  <div class="alert alert-<?= $messageType === 'ok' ? 'ok' : 'error' ?>"><?= e($message) ?></div>
<?php endif; ?>

<div class="panel">
  <div class="panel-head">
    <h2>账号与角色</h2>
    <span class="hint">员工数据 <?= e((string)$empCount) ?> 条 · 薪酬记录 <?= e((string)$payCount) ?> 条</span>
  </div>
  <table class="table">
    <thead><tr><th>序号</th><th>登录账号</th><th>显示名称</th><th>系统角色</th><th>创建时间</th></tr></thead>
    <tbody>
    <?php foreach ($users as $idx => $u): ?>
      <tr>
        <td><?= e((string)($idx + 1)) ?></td>
        <td><?= e($u['username']) ?></td>
        <td><?= e($u['display_name']) ?></td>
        <td><span class="tag tag-info"><?= e($u['role']) ?></span></td>
        <td><?= e($u['created_at']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="panel">
  <div class="panel-head">
    <h2>业务参数</h2>
    <span class="hint">调整后即时生效，请谨慎修改</span>
  </div>
  <table class="table">
    <thead><tr><th>参数项</th><th>参数说明</th><th>当前值</th><th>更新时间</th><th>操作</th></tr></thead>
    <tbody>
    <?php foreach ($settings as $s): ?>
      <tr>
        <td><?= e($s['item_key']) ?></td>
        <td><?= e($s['description']) ?></td>
        <td><?= e($s['item_value']) ?></td>
        <td><?= e($s['updated_at']) ?></td>
        <td>
          <form method="post" action="/settings.php" style="display:flex;gap:8px;align-items:center">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="item_key" value="<?= e($s['item_key']) ?>">
            <input class="field" style="height:30px;min-width:150px;padding:0 8px;border:1px solid #d6d7e3;border-radius:3px" type="text" name="item_value" value="<?= e($s['item_value']) ?>">
            <button class="btn" type="submit" style="height:30px;line-height:30px;padding:0 12px">保存</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="panel">
  <div class="panel-head"><h2>系统运行信息</h2></div>
  <div class="panel-body">
    <dl class="detail-grid">
      <div class="detail-row"><dt>平台版本</dt><dd>3.2.1</dd></div>
      <div class="detail-row"><dt>运行环境</dt><dd>PHP <?= e(PHP_VERSION) ?></dd></div>
      <div class="detail-row"><dt>数据存储</dt><dd>SQLite（data/byhr.db）</dd></div>
      <div class="detail-row"><dt>当前时间</dt><dd><?= e(date('Y-m-d H:i:s')) ?></dd></div>
      <div class="detail-row"><dt>社保联调</dt><dd>博远社保联调网关 · 127.0.0.1:8402</dd></div>
      <div class="detail-row"><dt>服务单位</dt><dd>无锡博远人力资源服务有限公司</dd></div>
    </dl>
  </div>
</div>
<?php render_footer();

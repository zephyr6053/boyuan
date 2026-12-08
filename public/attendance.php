<?php
/**
 * 博远人事管理平台 - 考勤管理
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_login();
require_once APP_ROOT . '/app/layout.php';

$pdo = db();

$kw = trim((string)($_GET['kw'] ?? ''));
$month = trim((string)($_GET['month'] ?? ''));
if ($month === '') {
    $month = '2026-09';
}
$status = trim((string)($_GET['status'] ?? ''));

$where = [];
$params = [];
if ($kw !== '') {
    $where[] = '(staff_no LIKE :kw OR real_name LIKE :kw2)';
    $params[':kw'] = '%' . $kw . '%';
    $params[':kw2'] = '%' . $kw . '%';
}
if ($month !== '') {
    $where[] = "check_date LIKE :month";
    $params[':month'] = $month . '%';
}
if ($status !== '') {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}
$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM attendance' . $whereSql);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$sumStmt = $pdo->prepare('SELECT COALESCE(SUM(work_hours),0) AS h FROM attendance' . $whereSql);
$sumStmt->execute($params);
$sumHours = (float)$sumStmt->fetchColumn();

$lateStmt = $pdo->prepare("SELECT COUNT(*) FROM attendance" . ($whereSql === '' ? ' WHERE status = :st' : $whereSql . ' AND status = :st'));
$lateParams = $params;
$lateParams[':st'] = '迟到';
$lateStmt->execute($lateParams);
$lateCount = (int)$lateStmt->fetchColumn();

$page = page_no();
$size = page_size();
$offset = ($page - 1) * $size;

$listStmt = $pdo->prepare('SELECT id, staff_no, real_name, check_date, check_in, check_out, work_hours, status, location FROM attendance' . $whereSql . ' ORDER BY check_date DESC, id ASC LIMIT :lim OFFSET :off');
foreach ($params as $k => $v) {
    $listStmt->bindValue($k, $v, PDO::PARAM_STR);
}
$listStmt->bindValue(':lim', $size, PDO::PARAM_INT);
$listStmt->bindValue(':off', $offset, PDO::PARAM_INT);
$listStmt->execute();
$rows = $listStmt->fetchAll();

$months = $pdo->query("SELECT DISTINCT substr(check_date, 1, 7) AS m FROM attendance ORDER BY m DESC")->fetchAll(PDO::FETCH_COLUMN);

render_header('考勤管理', 'attendance');
?>
<div class="panel">
  <form class="filter-bar" method="get" action="/attendance.php">
    <?= filter_field('工号 / 姓名', 'kw', $kw, '输入工号或姓名') ?>
    <label class="field">
      <span>考勤月份</span>
      <select name="month">
        <?php foreach ($months as $m): ?>
          <option value="<?= e($m) ?>"<?= $month === $m ? ' selected' : '' ?>><?= e($m) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field">
      <span>考勤状态</span>
      <select name="status">
        <option value="">全部状态</option>
        <?php foreach (['正常', '迟到', '早退', '年假', '事假', '病假', '缺卡'] as $s): ?>
          <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn" type="submit">筛 选</button>
    <a class="btn btn-light" href="/attendance.php">重置</a>
  </form>

  <div class="summary-line">
    <span>当月记录 <b><?= e((string)$total) ?></b> 条</span>
    <span>累计工时 <b><?= e(number_format($sumHours, 2)) ?></b> 小时</span>
    <span>迟到记录 <b><?= e((string)$lateCount) ?></b> 条</span>
  </div>

  <table class="table">
    <thead>
      <tr>
        <th>工号</th>
        <th>姓名</th>
        <th>考勤日期</th>
        <th>上班打卡</th>
        <th>下班打卡</th>
        <th class="num">工时</th>
        <th>状态</th>
        <th>打卡位置</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="8"><div class="table-empty">该月份暂无符合条件的考勤记录</div></td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= e($row['staff_no']) ?></td>
        <td><?= e($row['real_name']) ?></td>
        <td><?= e($row['check_date']) ?></td>
        <td><?= e($row['check_in']) ?></td>
        <td><?= e($row['check_out']) ?></td>
        <td class="num"><?= e(number_format((float)$row['work_hours'], 2)) ?></td>
        <td>
          <?php
            $cls = 'tag-muted';
            if ($row['status'] === '正常') {
                $cls = 'tag-ok';
            } elseif (in_array($row['status'], ['迟到', '早退', '缺卡'], true)) {
                $cls = 'tag-warn';
            }
          ?>
          <span class="tag <?= e($cls) ?>"><?= e($row['status']) ?></span>
        </td>
        <td><?= e($row['location']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php render_pager($page, $total, $size, ['kw' => $kw, 'month' => $month, 'status' => $status]); ?>
</div>
<?php render_footer();

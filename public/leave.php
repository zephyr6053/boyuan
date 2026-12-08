<?php
/**
 * 博远人事管理平台 - 假勤审批列表
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_login();
require_once APP_ROOT . '/app/layout.php';

$pdo = db();

$kw = trim((string)($_GET['kw'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$type = trim((string)($_GET['type'] ?? ''));

$where = [];
$params = [];
if ($kw !== '') {
    $where[] = '(request_no LIKE :kw OR staff_no LIKE :kw2 OR real_name LIKE :kw3)';
    $params[':kw'] = '%' . $kw . '%';
    $params[':kw2'] = '%' . $kw . '%';
    $params[':kw3'] = '%' . $kw . '%';
}
if ($status !== '') {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}
if ($type !== '') {
    $where[] = 'leave_type = :type';
    $params[':type'] = $type;
}
$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM leave_requests' . $whereSql);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$page = page_no();
$size = page_size();
$offset = ($page - 1) * $size;

$listStmt = $pdo->prepare('SELECT id, request_no, staff_no, real_name, leave_type, start_time, end_time, days, status, approver, created_at FROM leave_requests' . $whereSql . ' ORDER BY id DESC LIMIT :lim OFFSET :off');
foreach ($params as $k => $v) {
    $listStmt->bindValue($k, $v, PDO::PARAM_STR);
}
$listStmt->bindValue(':lim', $size, PDO::PARAM_INT);
$listStmt->bindValue(':off', $offset, PDO::PARAM_INT);
$listStmt->execute();
$rows = $listStmt->fetchAll();

$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status = '审批中'")->fetchColumn();

render_header('假勤审批', 'leave');
?>
<?php if (isset($_GET['created'])): ?>
  <div class="alert alert-ok">假勤申请已提交，等待审批人确认。</div>
<?php endif; ?>
<div class="panel">
  <form class="filter-bar" method="get" action="/leave.php">
    <?= filter_field('关键字', 'kw', $kw, '申请单号 / 工号 / 姓名') ?>
    <label class="field">
      <span>审批状态</span>
      <select name="status">
        <option value="">全部状态</option>
        <?php foreach (['审批中', '已通过', '已驳回'] as $s): ?>
          <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field">
      <span>假别</span>
      <select name="type">
        <option value="">全部假别</option>
        <?php foreach (['年假', '事假', '病假', '调休', '婚假', '产假', '丧假'] as $t): ?>
          <option value="<?= e($t) ?>"<?= $type === $t ? ' selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn" type="submit">筛 选</button>
    <a class="btn btn-light" href="/leave.php">重置</a>
    <a class="btn" href="/leave_new.php" style="margin-left:auto">新建假勤申请</a>
  </form>

  <div class="summary-line">
    <span>当前条件 <b><?= e((string)$total) ?></b> 条</span>
    <span>待审批 <b><?= e((string)$pendingCount) ?></b> 单</span>
  </div>

  <table class="table">
    <thead>
      <tr>
        <th>申请单号</th>
        <th>工号</th>
        <th>姓名</th>
        <th>假别</th>
        <th>开始时间</th>
        <th>结束时间</th>
        <th class="num">天数</th>
        <th>审批状态</th>
        <th>审批人</th>
        <th>操作</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="10"><div class="table-empty">暂无符合条件的假勤申请</div></td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><a href="/leave_detail.php?no=<?= e(urlencode($row['request_no'])) ?>"><?= e($row['request_no']) ?></a></td>
        <td><?= e($row['staff_no']) ?></td>
        <td><?= e($row['real_name']) ?></td>
        <td><?= e($row['leave_type']) ?></td>
        <td><?= e($row['start_time']) ?></td>
        <td><?= e($row['end_time']) ?></td>
        <td class="num"><?= e(number_format((float)$row['days'], 1)) ?></td>
        <td>
          <?php
            $cls = 'tag-muted';
            if ($row['status'] === '已通过') {
                $cls = 'tag-ok';
            } elseif ($row['status'] === '审批中') {
                $cls = 'tag-warn';
            } elseif ($row['status'] === '已驳回') {
                $cls = 'tag-bad';
            }
          ?>
          <span class="tag <?= e($cls) ?>"><?= e($row['status']) ?></span>
        </td>
        <td><?= e($row['approver']) ?></td>
        <td><a href="/leave_detail.php?no=<?= e(urlencode($row['request_no'])) ?>">查看</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php render_pager($page, $total, $size, ['kw' => $kw, 'status' => $status, 'type' => $type]); ?>
</div>
<?php render_footer();

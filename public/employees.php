<?php
/**
 * 博远人事管理平台 - 员工档案列表
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_login();
require_once APP_ROOT . '/app/layout.php';

$pdo = db();

$kw = trim((string)($_GET['kw'] ?? ''));
$dept = trim((string)($_GET['dept'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));

$where = [];
$params = [];
if ($kw !== '') {
    $where[] = '(staff_no LIKE :kw OR real_name LIKE :kw2 OR position LIKE :kw3)';
    $params[':kw'] = '%' . $kw . '%';
    $params[':kw2'] = '%' . $kw . '%';
    $params[':kw3'] = '%' . $kw . '%';
}
if ($dept !== '') {
    $where[] = 'department = :dept';
    $params[':dept'] = $dept;
}
if ($status !== '') {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}
$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM employees' . $whereSql);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$page = page_no();
$size = page_size();
$offset = ($page - 1) * $size;

$listStmt = $pdo->prepare('SELECT id, staff_no, real_name, gender, department, position, hire_date, status FROM employees' . $whereSql . ' ORDER BY id DESC LIMIT :lim OFFSET :off');
foreach ($params as $k => $v) {
    $listStmt->bindValue($k, $v, PDO::PARAM_STR);
}
$listStmt->bindValue(':lim', $size, PDO::PARAM_INT);
$listStmt->bindValue(':off', $offset, PDO::PARAM_INT);
$listStmt->execute();
$rows = $listStmt->fetchAll();

$depts = $pdo->query('SELECT DISTINCT department FROM employees ORDER BY department')->fetchAll(PDO::FETCH_COLUMN);

render_header('员工档案', 'employees');
?>
<div class="panel">
  <form class="filter-bar" method="get" action="/employees.php">
    <?= filter_field('关键字', 'kw', $kw, '工号 / 姓名 / 岗位') ?>
    <label class="field">
      <span>所属部门</span>
      <select name="dept">
        <option value="">全部部门</option>
        <?php foreach ($depts as $d): ?>
          <option value="<?= e($d) ?>"<?= $dept === $d ? ' selected' : '' ?>><?= e($d) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field">
      <span>在职状态</span>
      <select name="status">
        <option value="">全部状态</option>
        <?php foreach (['在职', '试用期', '离职'] as $s): ?>
          <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn" type="submit">筛 选</button>
    <a class="btn btn-light" href="/employees.php">重置</a>
  </form>

  <table class="table">
    <thead>
      <tr>
        <th>工号</th>
        <th>姓名</th>
        <th>性别</th>
        <th>部门</th>
        <th>岗位</th>
        <th>入职日期</th>
        <th>状态</th>
        <th>操作</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="8"><div class="table-empty">暂无符合条件的员工记录</div></td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= e($row['staff_no']) ?></td>
        <td><a href="/employee_detail.php?id=<?= e((string)$row['id']) ?>"><?= e($row['real_name']) ?></a></td>
        <td><?= e($row['gender']) ?></td>
        <td><?= e($row['department']) ?></td>
        <td><?= e($row['position']) ?></td>
        <td><?= e($row['hire_date']) ?></td>
        <td>
          <?php $cls = $row['status'] === '在职' ? 'tag-ok' : ($row['status'] === '试用期' ? 'tag-warn' : 'tag-muted'); ?>
          <span class="tag <?= e($cls) ?>"><?= e($row['status']) ?></span>
        </td>
        <td><a href="/employee_detail.php?id=<?= e((string)$row['id']) ?>">查看档案</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php render_pager($page, $total, $size, ['kw' => $kw, 'dept' => $dept, 'status' => $status]); ?>
</div>
<?php render_footer();

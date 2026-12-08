<?php
/**
 * 博远人事管理平台 - 薪酬管理列表
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_login();
require_once APP_ROOT . '/app/layout.php';

$pdo = db();

$kw = trim((string)($_GET['kw'] ?? ''));
$month = trim((string)($_GET['month'] ?? ''));
$dept = trim((string)($_GET['dept'] ?? ''));

$where = [];
$params = [];
if ($kw !== '') {
    $where[] = '(staff_no LIKE :kw OR real_name LIKE :kw2)';
    $params[':kw'] = '%' . $kw . '%';
    $params[':kw2'] = '%' . $kw . '%';
}
if ($month !== '') {
    $where[] = 'pay_month = :month';
    $params[':month'] = $month;
}
if ($dept !== '') {
    $where[] = 'department = :dept';
    $params[':dept'] = $dept;
}
$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM payroll' . $whereSql);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$sumStmt = $pdo->prepare('SELECT COALESCE(SUM(gross_pay),0) AS g, COALESCE(SUM(net_pay),0) AS n FROM payroll' . $whereSql);
$sumStmt->execute($params);
$sumRow = $sumStmt->fetch();

$page = page_no();
$size = page_size();
$offset = ($page - 1) * $size;

$listStmt = $pdo->prepare('SELECT id, staff_no, real_name, department, pay_month, gross_pay, social_insurance, housing_fund, tax, net_pay, pay_status FROM payroll' . $whereSql . ' ORDER BY pay_month DESC, id ASC LIMIT :lim OFFSET :off');
foreach ($params as $k => $v) {
    $listStmt->bindValue($k, $v, PDO::PARAM_STR);
}
$listStmt->bindValue(':lim', $size, PDO::PARAM_INT);
$listStmt->bindValue(':off', $offset, PDO::PARAM_INT);
$listStmt->execute();
$rows = $listStmt->fetchAll();

$months = $pdo->query('SELECT DISTINCT pay_month FROM payroll ORDER BY pay_month DESC')->fetchAll(PDO::FETCH_COLUMN);
$depts = $pdo->query('SELECT DISTINCT department FROM payroll ORDER BY department')->fetchAll(PDO::FETCH_COLUMN);

render_header('薪酬管理', 'payroll');
?>
<div class="panel">
  <form class="filter-bar" method="get" action="/payroll.php">
    <?= filter_field('工号 / 姓名', 'kw', $kw, '输入工号或姓名') ?>
    <label class="field">
      <span>工资月份</span>
      <select name="month">
        <option value="">全部月份</option>
        <?php foreach ($months as $m): ?>
          <option value="<?= e($m) ?>"<?= $month === $m ? ' selected' : '' ?>><?= e($m) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field">
      <span>所属部门</span>
      <select name="dept">
        <option value="">全部部门</option>
        <?php foreach ($depts as $d): ?>
          <option value="<?= e($d) ?>"<?= $dept === $d ? ' selected' : '' ?>><?= e($d) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn" type="submit">筛 选</button>
    <a class="btn btn-light" href="/payroll.php">重置</a>
  </form>

  <div class="summary-line">
    <span>当前条件下共 <b><?= e((string)$total) ?></b> 条记录</span>
    <span>应发合计 <b class="money"><?= e(number_format((float)$sumRow['g'], 2)) ?></b> 元</span>
    <span>实发合计 <b class="money"><?= e(number_format((float)$sumRow['n'], 2)) ?></b> 元</span>
  </div>

  <table class="table">
    <thead>
      <tr>
        <th>工号</th>
        <th>姓名</th>
        <th>部门</th>
        <th>工资月份</th>
        <th class="num">应发</th>
        <th class="num">社保</th>
        <th class="num">公积金</th>
        <th class="num">个税</th>
        <th class="num">实发</th>
        <th>状态</th>
        <th>操作</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="11"><div class="table-empty">暂无符合条件的薪酬记录</div></td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= e($row['staff_no']) ?></td>
        <td><?= e($row['real_name']) ?></td>
        <td><?= e($row['department']) ?></td>
        <td><?= e($row['pay_month']) ?></td>
        <td class="num"><?= e(number_format((float)$row['gross_pay'], 2)) ?></td>
        <td class="num"><?= e(number_format((float)$row['social_insurance'], 2)) ?></td>
        <td class="num"><?= e(number_format((float)$row['housing_fund'], 2)) ?></td>
        <td class="num"><?= e(number_format((float)$row['tax'], 2)) ?></td>
        <td class="num"><b><?= e(number_format((float)$row['net_pay'], 2)) ?></b></td>
        <td><span class="tag <?= $row['pay_status'] === '已发放' ? 'tag-ok' : 'tag-warn' ?>"><?= e($row['pay_status']) ?></span></td>
        <td><a href="/payroll_detail.php?id=<?= e((string)$row['id']) ?>">明细</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php render_pager($page, $total, $size, ['kw' => $kw, 'month' => $month, 'dept' => $dept]); ?>
</div>
<?php render_footer();

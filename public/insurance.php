<?php
/**
 * 博远人事管理平台 - 社保公积金
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_login();
require_once APP_ROOT . '/app/layout.php';

$pdo = db();

$kw = trim((string)($_GET['kw'] ?? ''));
$city = trim((string)($_GET['city'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));

$where = [];
$params = [];
if ($kw !== '') {
    $where[] = '(staff_no LIKE :kw OR real_name LIKE :kw2 OR account_no LIKE :kw3)';
    $params[':kw'] = '%' . $kw . '%';
    $params[':kw2'] = '%' . $kw . '%';
    $params[':kw3'] = '%' . $kw . '%';
}
if ($city !== '') {
    $where[] = 'city = :city';
    $params[':city'] = $city;
}
if ($status !== '') {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}
$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM social_insurance' . $whereSql);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$sumStmt = $pdo->prepare('SELECT COALESCE(SUM(company_part),0) AS c, COALESCE(SUM(personal_part),0) AS p FROM social_insurance' . $whereSql);
$sumStmt->execute($params);
$sumRow = $sumStmt->fetch();

$listStmt = $pdo->prepare('SELECT id, staff_no, real_name, city, base_amount, company_part, personal_part, insurance_month, status, account_no FROM social_insurance' . $whereSql . ' ORDER BY id ASC');
$listStmt->execute($params);
$rows = $listStmt->fetchAll();

$cities = $pdo->query('SELECT DISTINCT city FROM social_insurance ORDER BY city')->fetchAll(PDO::FETCH_COLUMN);

render_header('社保公积金', 'insurance');
?>
<div class="panel">
  <form class="filter-bar" method="get" action="/insurance.php">
    <?= filter_field('工号 / 姓名 / 账号', 'kw', $kw, '输入工号、姓名或社保账号') ?>
    <label class="field">
      <span>参保城市</span>
      <select name="city">
        <option value="">全部城市</option>
        <?php foreach ($cities as $c): ?>
          <option value="<?= e($c) ?>"<?= $city === $c ? ' selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field">
      <span>参保状态</span>
      <select name="status">
        <option value="">全部状态</option>
        <?php foreach (['正常参保', '已停保', '待申报'] as $s): ?>
          <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn" type="submit">筛 选</button>
    <a class="btn btn-light" href="/insurance.php">重置</a>
  </form>

  <div class="summary-line">
    <span>参保人员 <b><?= e((string)$total) ?></b> 人</span>
    <span>企业部分合计 <b class="money"><?= e(number_format((float)$sumRow['c'], 2)) ?></b> 元</span>
    <span>个人部分合计 <b class="money"><?= e(number_format((float)$sumRow['p'], 2)) ?></b> 元</span>
  </div>

  <table class="table">
    <thead>
      <tr>
        <th>工号</th>
        <th>姓名</th>
        <th>参保城市</th>
        <th class="num">缴费基数</th>
        <th class="num">企业部分</th>
        <th class="num">个人部分</th>
        <th>参保月份</th>
        <th>参保状态</th>
        <th>社保账号</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="9"><div class="table-empty">暂无符合条件的参保记录</div></td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= e($row['staff_no']) ?></td>
        <td><?= e($row['real_name']) ?></td>
        <td><?= e($row['city']) ?></td>
        <td class="num"><?= e(number_format((float)$row['base_amount'], 2)) ?></td>
        <td class="num"><?= e(number_format((float)$row['company_part'], 2)) ?></td>
        <td class="num"><?= e(number_format((float)$row['personal_part'], 2)) ?></td>
        <td><?= e($row['insurance_month']) ?></td>
        <td><span class="tag <?= $row['status'] === '正常参保' ? 'tag-ok' : ($row['status'] === '待申报' ? 'tag-warn' : 'tag-muted') ?>"><?= e($row['status']) ?></span></td>
        <td><?= e($row['account_no']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="panel">
  <div class="panel-head">
    <h2>本月申报提示</h2>
    <span class="hint">每月 5 日至 20 日办理</span>
  </div>
  <div class="panel-body" style="font-size:13px;color:#55576e;line-height:2">
    无锡、江阴、宜兴三地参保基数上限与下限存在差异，调整前请与当地社保经办机构确认最新口径。
    新入职员工应在用工之日起 30 日内完成参保登记；离职员工须在当月 20 日前提交停保申请，避免产生空档。
    公积金缴存比例统一按 6% 计提，企业与个人部分同比例缴纳。
  </div>
</div>
<?php render_footer();

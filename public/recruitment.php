<?php
/**
 * 博远人事管理平台 - 招聘管理
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_login();
require_once APP_ROOT . '/app/layout.php';

$pdo = db();

$kw = trim((string)($_GET['kw'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$channel = trim((string)($_GET['channel'] ?? ''));

$where = [];
$params = [];
if ($kw !== '') {
    $where[] = '(job_no LIKE :kw OR job_title LIKE :kw2 OR department LIKE :kw3)';
    $params[':kw'] = '%' . $kw . '%';
    $params[':kw2'] = '%' . $kw . '%';
    $params[':kw3'] = '%' . $kw . '%';
}
if ($status !== '') {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}
if ($channel !== '') {
    $where[] = 'channel = :channel';
    $params[':channel'] = $channel;
}
$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare('SELECT * FROM recruitments' . $whereSql . ' ORDER BY id DESC');
$stmt->execute($params);
$rows = $stmt->fetchAll();

$totalHead = 0;
$totalHired = 0;
foreach ($rows as $r) {
    $totalHead += (int)$r['headcount'];
    $totalHired += (int)$r['hired_count'];
}

$channels = $pdo->query('SELECT DISTINCT channel FROM recruitments ORDER BY channel')->fetchAll(PDO::FETCH_COLUMN);

render_header('招聘管理', 'recruitment');
?>
<div class="panel">
  <form class="filter-bar" method="get" action="/recruitment.php">
    <?= filter_field('岗位关键字', 'kw', $kw, '岗位编号 / 岗位 / 部门') ?>
    <label class="field">
      <span>招聘状态</span>
      <select name="status">
        <option value="">全部状态</option>
        <?php foreach (['进行中', '已到岗', '暂停', '已关闭'] as $s): ?>
          <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field">
      <span>发布渠道</span>
      <select name="channel">
        <option value="">全部渠道</option>
        <?php foreach ($channels as $c): ?>
          <option value="<?= e($c) ?>"<?= $channel === $c ? ' selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn" type="submit">筛 选</button>
    <a class="btn btn-light" href="/recruitment.php">重置</a>
  </form>

  <div class="summary-line">
    <span>岗位需求合计 <b><?= e((string)$totalHead) ?></b> 人</span>
    <span>累计到岗 <b><?= e((string)$totalHired) ?></b> 人</span>
    <span>到岗完成率 <b><?= e((string)($totalHead > 0 ? round($totalHired / $totalHead * 100, 1) : '0.0')) ?>%</b></span>
  </div>

  <table class="table">
    <thead>
      <tr>
        <th>岗位编号</th>
        <th>招聘岗位</th>
        <th>所属部门</th>
        <th class="num">需求人数</th>
        <th class="num">到岗人数</th>
        <th>招聘状态</th>
        <th>发布渠道</th>
        <th>薪资范围</th>
        <th>发布日期</th>
        <th>操作</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="10"><div class="table-empty">暂无符合条件的招聘岗位</div></td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= e($row['job_no']) ?></td>
        <td><a href="/recruitment_detail.php?id=<?= e((string)$row['id']) ?>"><?= e($row['job_title']) ?></a></td>
        <td><?= e($row['department']) ?></td>
        <td class="num"><?= e((string)$row['headcount']) ?></td>
        <td class="num"><?= e((string)$row['hired_count']) ?></td>
        <td>
          <?php
            $cls = 'tag-muted';
            if ($row['status'] === '进行中') {
                $cls = 'tag-warn';
            } elseif ($row['status'] === '已到岗') {
                $cls = 'tag-ok';
            } elseif ($row['status'] === '已关闭') {
                $cls = 'tag-muted';
            }
          ?>
          <span class="tag <?= e($cls) ?>"><?= e($row['status']) ?></span>
        </td>
        <td><?= e($row['channel']) ?></td>
        <td><?= e($row['salary_range']) ?></td>
        <td><?= e($row['publish_date']) ?></td>
        <td><a href="/recruitment_detail.php?id=<?= e((string)$row['id']) ?>">详情</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php render_footer();

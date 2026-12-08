<?php
/**
 * 博远人事管理平台 - 招聘岗位详情
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_login();
require_once APP_ROOT . '/app/layout.php';

$pdo = db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM recruitments WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$job = $stmt->fetch();

if (!$job) {
    render_header('招聘详情', 'recruitment');
    echo '<div class="panel"><div class="panel-body"><div class="table-empty">未找到该招聘岗位。</div>'
        . '<div style="text-align:center"><a class="btn btn-light" href="/recruitment.php">返回招聘列表</a></div></div></div>';
    render_footer();
    exit;
}

$deptStaff = $pdo->prepare('SELECT staff_no, real_name, position, hire_date, status FROM employees WHERE department = :d ORDER BY hire_date DESC');
$deptStaff->execute([':d' => $job['department']]);
$deptRows = $deptStaff->fetchAll();

$gap = (int)$job['headcount'] - (int)$job['hired_count'];

render_header('招聘详情', 'recruitment');
?>
<a class="back-link" href="/recruitment.php">← 返回招聘列表</a>

<div class="stat-grid">
  <div class="stat-card">
    <div class="label">需求人数</div>
    <div class="value"><?= e((string)$job['headcount']) ?><span class="unit">人</span></div>
  </div>
  <div class="stat-card">
    <div class="label">到岗人数</div>
    <div class="value"><?= e((string)$job['hired_count']) ?><span class="unit">人</span></div>
  </div>
  <div class="stat-card">
    <div class="label">待补人数</div>
    <div class="value"><?= e((string)max(0, $gap)) ?><span class="unit">人</span></div>
  </div>
  <div class="stat-card">
    <div class="label">招聘状态</div>
    <div class="value" style="font-size:20px"><?= e($job['status']) ?></div>
    <div class="hint">负责人 <?= e($job['owner']) ?></div>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h2><?= e($job['job_title']) ?> · <?= e($job['job_no']) ?></h2></div>
  <div class="panel-body">
    <dl class="detail-grid">
      <div class="detail-row"><dt>岗位编号</dt><dd><?= e($job['job_no']) ?></dd></div>
      <div class="detail-row"><dt>招聘岗位</dt><dd><?= e($job['job_title']) ?></dd></div>
      <div class="detail-row"><dt>所属部门</dt><dd><?= e($job['department']) ?></dd></div>
      <div class="detail-row"><dt>需求人数</dt><dd><?= e((string)$job['headcount']) ?> 人</dd></div>
      <div class="detail-row"><dt>到岗人数</dt><dd><?= e((string)$job['hired_count']) ?> 人</dd></div>
      <div class="detail-row"><dt>招聘状态</dt><dd><?= e($job['status']) ?></dd></div>
      <div class="detail-row"><dt>发布渠道</dt><dd><?= e($job['channel']) ?></dd></div>
      <div class="detail-row"><dt>薪资范围</dt><dd><?= e($job['salary_range']) ?></dd></div>
      <div class="detail-row"><dt>发布日期</dt><dd><?= e($job['publish_date']) ?></dd></div>
      <div class="detail-row"><dt>招聘负责人</dt><dd><?= e($job['owner']) ?></dd></div>
      <div class="detail-row detail-full"><dt>岗位要求</dt><dd><?= e($job['requirement']) ?></dd></div>
    </dl>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <h2><?= e($job['department']) ?> 现有人员</h2>
    <span class="hint">用于评估团队结构与招聘缺口</span>
  </div>
  <table class="table">
    <thead><tr><th>工号</th><th>姓名</th><th>岗位</th><th>入职日期</th><th>状态</th></tr></thead>
    <tbody>
    <?php foreach ($deptRows as $d): ?>
      <tr>
        <td><?= e($d['staff_no']) ?></td>
        <td><?= e($d['real_name']) ?></td>
        <td><?= e($d['position']) ?></td>
        <td><?= e($d['hire_date']) ?></td>
        <td><span class="tag <?= $d['status'] === '离职' ? 'tag-muted' : 'tag-ok' ?>"><?= e($d['status']) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php render_footer();

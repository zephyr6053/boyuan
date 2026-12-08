<?php
/**
 * 博远人事管理平台 - 工作台
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_login();
require_once APP_ROOT . '/app/layout.php';

$pdo = db();

$activeCount = (int)$pdo->query("SELECT COUNT(*) FROM employees WHERE status = '在职'")->fetchColumn();
$probationCount = (int)$pdo->query("SELECT COUNT(*) FROM employees WHERE status = '试用期'")->fetchColumn();
$leftCount = (int)$pdo->query("SELECT COUNT(*) FROM employees WHERE status = '离职'")->fetchColumn();

// 统计参考月份取当前薪酬账期，避免月末未结转时显示空值
$refMonth = (string)$pdo->query("SELECT MAX(pay_month) FROM payroll")->fetchColumn();
if ($refMonth === '') {
    $refMonth = date('Y-m');
}
$refStart = $refMonth . '-01';
$refEnd = date('Y-m-t', strtotime($refStart));

$enterStmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE hire_date BETWEEN :a AND :b");
$enterStmt->execute([':a' => $refStart, ':b' => $refEnd]);
$enterCount = (int)$enterStmt->fetchColumn();

$leavePending = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status = '审批中'")->fetchColumn();

$siPending = (int)$pdo->query("SELECT COUNT(*) FROM social_insurance WHERE status = '待申报'")->fetchColumn();

$monthlyAttendance = (int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE status = '迟到'")->fetchColumn();

$recentLeaves = $pdo->query("SELECT request_no, real_name, leave_type, start_time, end_time, days, status FROM leave_requests ORDER BY id DESC LIMIT 6")->fetchAll();

$openJobs = $pdo->query("SELECT job_no, job_title, department, headcount, hired_count, status FROM recruitments ORDER BY id DESC LIMIT 5")->fetchAll();

$contractAlerts = $pdo->query("SELECT staff_no, real_name, department, contract_end FROM employees WHERE status <> '离职' ORDER BY contract_end ASC LIMIT 5")->fetchAll();

$deptStats = $pdo->query("SELECT department, COUNT(*) AS total FROM employees WHERE status <> '离职' GROUP BY department ORDER BY total DESC")->fetchAll();

render_header('工作台', 'dashboard');
?>
<div class="stat-grid">
  <div class="stat-card">
    <div class="label">在职人数</div>
    <div class="value"><?= e((string)$activeCount) ?><span class="unit">人</span></div>
    <div class="hint">另有试用期 <?= e((string)$probationCount) ?> 人</div>
  </div>
  <div class="stat-card">
    <div class="label">本月入离职</div>
    <div class="value"><?= e((string)$enterCount) ?><span class="unit">人入职</span></div>
    <div class="hint">统计账期 <?= e($refMonth) ?> · 累计离职 <?= e((string)$leftCount) ?> 人</div>
  </div>
  <div class="stat-card">
    <div class="label">待审假勤</div>
    <div class="value"><?= e((string)$leavePending) ?><span class="unit">单</span></div>
    <div class="hint">待主管与人事共同确认</div>
  </div>
  <div class="stat-card">
    <div class="label">社保待办</div>
    <div class="value"><?= e((string)$siPending) ?><span class="unit">项</span></div>
    <div class="hint">参保基数年度调整待申报</div>
  </div>
</div>

<div class="two-col">
  <div class="panel">
    <div class="panel-head">
      <h2>近期假勤申请</h2>
      <a class="hint" href="/leave.php">查看全部</a>
    </div>
    <table class="table">
      <thead>
        <tr>
          <th>申请单号</th>
          <th>申请人</th>
          <th>假别</th>
          <th>起止时间</th>
          <th class="num">天数</th>
          <th>状态</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($recentLeaves as $row): ?>
        <tr>
          <td><a href="/leave_detail.php?no=<?= e(urlencode($row['request_no'])) ?>"><?= e($row['request_no']) ?></a></td>
          <td><?= e($row['real_name']) ?></td>
          <td><?= e($row['leave_type']) ?></td>
          <td><?= e($row['start_time']) ?> ~ <?= e($row['end_time']) ?></td>
          <td class="num"><?= e(number_format((float)$row['days'], 1)) ?></td>
          <td><?php
            $cls = 'tag-muted';
            if ($row['status'] === '已通过') {
                $cls = 'tag-ok';
            } elseif ($row['status'] === '审批中') {
                $cls = 'tag-warn';
            } elseif ($row['status'] === '已驳回') {
                $cls = 'tag-bad';
            }
          ?><span class="tag <?= e($cls) ?>"><?= e($row['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h2>在招岗位进度</h2>
      <a class="hint" href="/recruitment.php">招聘管理</a>
    </div>
    <ul class="quick-list" style="padding:0 20px">
      <?php foreach ($openJobs as $job): ?>
        <li>
          <div>
            <div><?= e($job['job_title']) ?></div>
            <div class="meta"><?= e($job['department']) ?> · <?= e($job['job_no']) ?></div>
          </div>
          <div>
            <span class="tag tag-info"><?= e($job['hired_count']) ?> / <?= e($job['headcount']) ?></span>
            <div class="meta" style="text-align:right"><?= e($job['status']) ?></div>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<div class="two-col">
  <div class="panel">
    <div class="panel-head">
      <h2>部门在职分布</h2>
      <span class="hint">统计口径：在职与试用期</span>
    </div>
    <table class="table">
      <thead>
        <tr><th>部门</th><th class="num">在职人数</th><th>占比</th></tr>
      </thead>
      <tbody>
      <?php
      $base = max(1, $activeCount + $probationCount);
      foreach ($deptStats as $d):
          $pct = round(((int)$d['total']) / $base * 100, 1);
      ?>
        <tr>
          <td><?= e($d['department']) ?></td>
          <td class="num"><?= e((string)$d['total']) ?></td>
          <td><?= e((string)$pct) ?>%</td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h2>合同到期提醒</h2>
      <a class="hint" href="/employees.php">员工档案</a>
    </div>
    <ul class="quick-list" style="padding:0 20px">
      <?php foreach ($contractAlerts as $c): ?>
        <li>
          <div>
            <div><?= e($c['real_name']) ?> <span class="meta"><?= e($c['staff_no']) ?></span></div>
            <div class="meta"><?= e($c['department']) ?></div>
          </div>
          <div class="meta"><?= e($c['contract_end']) ?> 到期</div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <h2>本月考勤提示</h2>
    <a class="hint" href="/attendance.php">考勤管理</a>
  </div>
  <div class="panel-body" style="font-size:13px;color:#55576e;line-height:2">
    本月累计迟到记录 <b style="color:#3c3a7a"><?= e((string)$monthlyAttendance) ?></b> 条，主要集中于早高峰通勤时段。
    已通知各部门负责人核对打卡异常记录，并提醒员工在次月 3 日前提交补卡说明。
    社保参保基数年度调整申报窗口为每月 5 日至 20 日，请提前完成材料准备。
  </div>
</div>
<?php render_footer();

<?php
/**
 * 博远人事管理平台 - 员工档案详情
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_login();
require_once APP_ROOT . '/app/layout.php';

$pdo = db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM employees WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$emp = $stmt->fetch();

if (!$emp) {
    render_header('员工档案', 'employees');
    echo '<div class="panel"><div class="panel-body"><div class="table-empty">未找到该员工档案，可能已归档或工号有误。</div>'
        . '<div style="text-align:center"><a class="btn btn-light" href="/employees.php">返回员工列表</a></div></div></div>';
    render_footer();
    exit;
}

$payStmt = $pdo->prepare('SELECT pay_month, gross_pay, net_pay, pay_status FROM payroll WHERE staff_no = :s ORDER BY pay_month DESC LIMIT 5');
$payStmt->execute([':s' => $emp['staff_no']]);
$payRows = $payStmt->fetchAll();

$attStmt = $pdo->prepare('SELECT check_date, check_in, check_out, work_hours, status FROM attendance WHERE staff_no = :s ORDER BY check_date DESC LIMIT 6');
$attStmt->execute([':s' => $emp['staff_no']]);
$attRows = $attStmt->fetchAll();

$siStmt = $pdo->prepare('SELECT city, base_amount, company_part, personal_part, insurance_month, status FROM social_insurance WHERE staff_no = :s ORDER BY insurance_month DESC LIMIT 1');
$siStmt->execute([':s' => $emp['staff_no']]);
$si = $siStmt->fetch();

$leaveStmt = $pdo->prepare('SELECT request_no, leave_type, start_time, end_time, days, status FROM leave_requests WHERE staff_no = :s ORDER BY id DESC LIMIT 5');
$leaveStmt->execute([':s' => $emp['staff_no']]);
$leaveRows = $leaveStmt->fetchAll();

render_header('员工档案详情', 'employees');
?>
<a class="back-link" href="/employees.php">← 返回员工列表</a>

<div class="panel">
  <div class="panel-head">
    <h2><?= e($emp['real_name']) ?> · <?= e($emp['staff_no']) ?></h2>
    <span class="tag <?= $emp['status'] === '在职' ? 'tag-ok' : ($emp['status'] === '试用期' ? 'tag-warn' : 'tag-muted') ?>"><?= e($emp['status']) ?></span>
  </div>
  <div class="panel-body">
    <dl class="detail-grid">
      <div class="detail-row"><dt>工号</dt><dd><?= e($emp['staff_no']) ?></dd></div>
      <div class="detail-row"><dt>姓名</dt><dd><?= e($emp['real_name']) ?></dd></div>
      <div class="detail-row"><dt>性别</dt><dd><?= e($emp['gender']) ?></dd></div>
      <div class="detail-row"><dt>学历</dt><dd><?= e($emp['education']) ?></dd></div>
      <div class="detail-row"><dt>所属部门</dt><dd><?= e($emp['department']) ?></dd></div>
      <div class="detail-row"><dt>岗位</dt><dd><?= e($emp['position']) ?></dd></div>
      <div class="detail-row"><dt>入职日期</dt><dd><?= e($emp['hire_date']) ?></dd></div>
      <div class="detail-row"><dt>合同到期</dt><dd><?= e($emp['contract_end']) ?></dd></div>
      <div class="detail-row"><dt>联系电话</dt><dd><?= e($emp['phone']) ?></dd></div>
      <div class="detail-row"><dt>企业邮箱</dt><dd><?= e($emp['email']) ?></dd></div>
      <div class="detail-row detail-full"><dt>备注</dt><dd><?= e($emp['remark'] === '' ? '无' : $emp['remark']) ?></dd></div>
    </dl>
  </div>
</div>

<div class="two-col">
  <div class="panel">
    <div class="panel-head">
      <h2>近期薪酬记录</h2>
      <a class="hint" href="/payroll.php?kw=<?= e(urlencode($emp['staff_no'])) ?>">薪酬管理</a>
    </div>
    <table class="table">
      <thead><tr><th>工资月份</th><th class="num">应发合计</th><th class="num">实发合计</th><th>发放状态</th></tr></thead>
      <tbody>
      <?php if (!$payRows): ?>
        <tr><td colspan="4"><div class="table-empty">暂无薪酬记录</div></td></tr>
      <?php endif; ?>
      <?php foreach ($payRows as $p): ?>
        <tr>
          <td><?= e($p['pay_month']) ?></td>
          <td class="num"><?= e(number_format((float)$p['gross_pay'], 2)) ?></td>
          <td class="num"><?= e(number_format((float)$p['net_pay'], 2)) ?></td>
          <td><span class="tag <?= $p['pay_status'] === '已发放' ? 'tag-ok' : 'tag-warn' ?>"><?= e($p['pay_status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h2>社保参保信息</h2>
      <a class="hint" href="/insurance.php?kw=<?= e(urlencode($emp['staff_no'])) ?>">社保公积金</a>
    </div>
    <div class="panel-body">
      <?php if (!$si): ?>
        <div class="table-empty">暂无参保记录</div>
      <?php else: ?>
        <dl class="detail-grid" style="grid-template-columns:1fr">
          <div class="detail-row"><dt>参保城市</dt><dd><?= e($si['city']) ?></dd></div>
          <div class="detail-row"><dt>缴费基数</dt><dd class="money"><?= e(number_format((float)$si['base_amount'], 2)) ?> 元</dd></div>
          <div class="detail-row"><dt>企业部分</dt><dd class="money"><?= e(number_format((float)$si['company_part'], 2)) ?> 元</dd></div>
          <div class="detail-row"><dt>个人部分</dt><dd class="money"><?= e(number_format((float)$si['personal_part'], 2)) ?> 元</dd></div>
          <div class="detail-row"><dt>参保月份</dt><dd><?= e($si['insurance_month']) ?></dd></div>
          <div class="detail-row"><dt>参保状态</dt><dd><?= e($si['status']) ?></dd></div>
        </dl>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="two-col">
  <div class="panel">
    <div class="panel-head"><h2>近期考勤</h2></div>
    <table class="table">
      <thead><tr><th>日期</th><th>上班打卡</th><th>下班打卡</th><th class="num">工时</th><th>状态</th></tr></thead>
      <tbody>
      <?php if (!$attRows): ?>
        <tr><td colspan="5"><div class="table-empty">暂无考勤记录</div></td></tr>
      <?php endif; ?>
      <?php foreach ($attRows as $a): ?>
        <tr>
          <td><?= e($a['check_date']) ?></td>
          <td><?= e($a['check_in']) ?></td>
          <td><?= e($a['check_out']) ?></td>
          <td class="num"><?= e(number_format((float)$a['work_hours'], 2)) ?></td>
          <td><span class="tag <?= $a['status'] === '正常' ? 'tag-ok' : ($a['status'] === '迟到' ? 'tag-warn' : 'tag-muted') ?>"><?= e($a['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="panel">
    <div class="panel-head"><h2>假勤记录</h2></div>
    <table class="table">
      <thead><tr><th>申请单号</th><th>假别</th><th class="num">天数</th><th>状态</th></tr></thead>
      <tbody>
      <?php if (!$leaveRows): ?>
        <tr><td colspan="4"><div class="table-empty">暂无假勤记录</div></td></tr>
      <?php endif; ?>
      <?php foreach ($leaveRows as $l): ?>
        <tr>
          <td><a href="/leave_detail.php?no=<?= e(urlencode($l['request_no'])) ?>"><?= e($l['request_no']) ?></a></td>
          <td><?= e($l['leave_type']) ?></td>
          <td class="num"><?= e(number_format((float)$l['days'], 1)) ?></td>
          <td><?= e($l['status']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_footer();

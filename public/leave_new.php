<?php
/**
 * 博远人事管理平台 - 新建假勤申请
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_login();
require_once APP_ROOT . '/app/layout.php';

$pdo = db();
$errors = [];
$staffNo = '';
$leaveType = '年假';
$startTime = '';
$endTime = '';
$days = '';
$reason = '';
$approver = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $staffNo = trim((string)($_POST['staff_no'] ?? ''));
    $leaveType = trim((string)($_POST['leave_type'] ?? ''));
    $startTime = trim((string)($_POST['start_time'] ?? ''));
    $endTime = trim((string)($_POST['end_time'] ?? ''));
    $days = trim((string)($_POST['days'] ?? ''));
    $reason = trim((string)($_POST['reason'] ?? ''));
    $approver = trim((string)($_POST['approver'] ?? ''));

    if ($staffNo === '') {
        $errors[] = '请填写申请人工号';
    }
    if (!in_array($leaveType, ['年假', '事假', '病假', '调休', '婚假', '产假', '丧假'], true)) {
        $errors[] = '请选择有效的假别';
    }
    if ($startTime === '' || $endTime === '') {
        $errors[] = '请填写起止时间';
    }
    if (!is_numeric($days) || (float)$days <= 0) {
        $errors[] = '申请天数需为大于 0 的数字';
    }
    if ($reason === '') {
        $errors[] = '请填写请假事由';
    }
    if ($approver === '') {
        $errors[] = '请选择审批人';
    }

    $emp = null;
    if (!$errors) {
        $empStmt = $pdo->prepare('SELECT staff_no, real_name FROM employees WHERE staff_no = :s LIMIT 1');
        $empStmt->execute([':s' => $staffNo]);
        $emp = $empStmt->fetch();
        if (!$emp) {
            $errors[] = '工号在员工档案中不存在';
        }
    }

    if (!$errors && $emp) {
        $seq = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests")->fetchColumn() + 1;
        $requestNo = 'LV' . date('Ymd') . str_pad((string)$seq, 3, '0', STR_PAD_LEFT);
        $insStmt = $pdo->prepare('INSERT INTO leave_requests (request_no, staff_no, real_name, leave_type, start_time, end_time, days, reason, status, approver, created_at) VALUES (:no, :sn, :rn, :lt, :st, :et, :days, :reason, :status, :approver, :created)');
        $insStmt->execute([
            ':no'       => $requestNo,
            ':sn'       => $emp['staff_no'],
            ':rn'       => $emp['real_name'],
            ':lt'       => $leaveType,
            ':st'       => $startTime,
            ':et'       => $endTime,
            ':days'     => (float)$days,
            ':reason'   => $reason,
            ':status'   => '审批中',
            ':approver' => $approver,
            ':created'  => date('Y-m-d H:i:s'),
        ]);
        header('Location: /leave.php?created=1');
        exit;
    }
}

$employees = $pdo->query("SELECT staff_no, real_name, department FROM employees WHERE status <> '离职' ORDER BY staff_no")->fetchAll();
$approvers = $pdo->query("SELECT display_name, role FROM users ORDER BY id")->fetchAll();

render_header('新建假勤申请', 'leave');
?>
<a class="back-link" href="/leave.php">← 返回假勤列表</a>

<div class="panel">
  <div class="panel-head">
    <h2>假勤申请单</h2>
    <span class="hint">提交后进入审批流程，审批人确认后生效</span>
  </div>
  <div class="panel-body">
    <?php if ($errors): ?>
      <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
          <div><?= e($err) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <form method="post" action="/leave_new.php">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <div class="form-grid">
        <label class="field">
          <span>申请人工号</span>
          <select name="staff_no" required>
            <option value="">请选择申请人</option>
            <?php foreach ($employees as $emp): ?>
              <option value="<?= e($emp['staff_no']) ?>"<?= $staffNo === $emp['staff_no'] ? ' selected' : '' ?>><?= e($emp['staff_no'] . ' · ' . $emp['real_name'] . ' · ' . $emp['department']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">
          <span>假别</span>
          <select name="leave_type" required>
            <?php foreach (['年假', '事假', '病假', '调休', '婚假', '产假', '丧假'] as $t): ?>
              <option value="<?= e($t) ?>"<?= $leaveType === $t ? ' selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">
          <span>开始时间</span>
          <input type="text" name="start_time" value="<?= e($startTime) ?>" placeholder="2026-09-20 09:00" required>
        </label>
        <label class="field">
          <span>结束时间</span>
          <input type="text" name="end_time" value="<?= e($endTime) ?>" placeholder="2026-09-21 18:00" required>
        </label>
        <label class="field">
          <span>申请天数</span>
          <input type="text" name="days" value="<?= e($days) ?>" placeholder="1.0" required>
        </label>
        <label class="field">
          <span>审批人</span>
          <select name="approver" required>
            <option value="">请选择审批人</option>
            <?php foreach ($approvers as $ap): ?>
              <option value="<?= e($ap['display_name']) ?>"<?= $approver === $ap['display_name'] ? ' selected' : '' ?>><?= e($ap['display_name'] . ' · ' . $ap['role']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field full">
          <span>请假事由</span>
          <textarea name="reason" placeholder="请简要说明请假原因，便于审批人判断" required><?= e($reason) ?></textarea>
        </label>
      </div>
      <div class="form-actions">
        <button class="btn" type="submit">提交申请</button>
        <a class="btn btn-light" href="/leave.php">取消</a>
      </div>
    </form>
  </div>
</div>
<?php render_footer();

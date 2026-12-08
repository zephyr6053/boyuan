<?php
/**
 * 博远人事管理平台 - 假勤申请详情
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_login();
require_once APP_ROOT . '/app/layout.php';

$pdo = db();
$no = trim((string)($_GET['no'] ?? ''));
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $no = trim((string)($_POST['no'] ?? ''));
    $decision = (string)($_POST['decision'] ?? '');

    if (!in_array($decision, ['已通过', '已驳回'], true)) {
        $message = '请选择审批结论';
        $messageType = 'error';
    } else {
        $upd = $pdo->prepare("UPDATE leave_requests SET status = :st WHERE request_no = :no AND status = '审批中'");
        $upd->execute([':st' => $decision, ':no' => $no]);
        if ($upd->rowCount() > 0) {
            $message = '审批结论已记录：' . $decision;
            $messageType = 'ok';
        } else {
            $message = '该申请单不存在或已完成审批，未做改动';
            $messageType = 'error';
        }
    }
}

$stmt = $pdo->prepare('SELECT * FROM leave_requests WHERE request_no = :no LIMIT 1');
$stmt->execute([':no' => $no]);
$row = $stmt->fetch();

if (!$row) {
    render_header('假勤申请详情', 'leave');
    echo '<div class="panel"><div class="panel-body"><div class="table-empty">未找到该假勤申请单。</div>'
        . '<div style="text-align:center"><a class="btn btn-light" href="/leave.php">返回假勤列表</a></div></div></div>';
    render_footer();
    exit;
}

$empStmt = $pdo->prepare('SELECT department, position FROM employees WHERE staff_no = :s LIMIT 1');
$empStmt->execute([':s' => $row['staff_no']]);
$emp = $empStmt->fetch();

render_header('假勤申请详情', 'leave');
?>
<a class="back-link" href="/leave.php">← 返回假勤列表</a>

<?php if ($message !== ''): ?>
  <div class="alert alert-<?= $messageType === 'ok' ? 'ok' : 'error' ?>"><?= e($message) ?></div>
<?php endif; ?>

<div class="panel">
  <div class="panel-head">
    <h2><?= e($row['request_no']) ?></h2>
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
  </div>
  <div class="panel-body">
    <dl class="detail-grid">
      <div class="detail-row"><dt>申请单号</dt><dd><?= e($row['request_no']) ?></dd></div>
      <div class="detail-row"><dt>申请人</dt><dd><?= e($row['real_name']) ?>（<?= e($row['staff_no']) ?>）</dd></div>
      <div class="detail-row"><dt>所属部门</dt><dd><?= e($emp['department'] ?? '—') ?></dd></div>
      <div class="detail-row"><dt>岗位</dt><dd><?= e($emp['position'] ?? '—') ?></dd></div>
      <div class="detail-row"><dt>假别</dt><dd><?= e($row['leave_type']) ?></dd></div>
      <div class="detail-row"><dt>申请天数</dt><dd><?= e(number_format((float)$row['days'], 1)) ?> 天</dd></div>
      <div class="detail-row"><dt>开始时间</dt><dd><?= e($row['start_time']) ?></dd></div>
      <div class="detail-row"><dt>结束时间</dt><dd><?= e($row['end_time']) ?></dd></div>
      <div class="detail-row"><dt>审批人</dt><dd><?= e($row['approver']) ?></dd></div>
      <div class="detail-row"><dt>提交时间</dt><dd><?= e($row['created_at']) ?></dd></div>
      <div class="detail-row detail-full"><dt>请假事由</dt><dd><?= e($row['reason']) ?></dd></div>
    </dl>

    <?php if ($row['status'] === '审批中'): ?>
      <div class="section-title">审批处理</div>
      <form method="post" action="/leave_detail.php">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="no" value="<?= e($row['request_no']) ?>">
        <div class="form-actions" style="border-top:0;margin-top:0;padding-top:0">
          <button class="btn" type="submit" name="decision" value="已通过">通过申请</button>
          <button class="btn btn-light" type="submit" name="decision" value="已驳回">驳回申请</button>
        </div>
      </form>
    <?php else: ?>
      <div class="panel-body" style="padding-left:0;padding-right:0;color:#7d7f96;font-size:13px">
        该申请单已完成审批，审批结论为「<?= e($row['status']) ?>」，无需再次处理。
      </div>
    <?php endif; ?>
  </div>
</div>
<?php render_footer();

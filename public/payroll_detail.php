<?php
/**
 * 博远人事管理平台 - 薪酬明细
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_login();
require_once APP_ROOT . '/app/layout.php';

$pdo = db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM payroll WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    render_header('薪酬明细', 'payroll');
    echo '<div class="panel"><div class="panel-body"><div class="table-empty">未找到该薪酬记录。</div>'
        . '<div style="text-align:center"><a class="btn btn-light" href="/payroll.php">返回薪酬列表</a></div></div></div>';
    render_footer();
    exit;
}

$siStmt = $pdo->prepare('SELECT city, base_amount, company_part, personal_part, insurance_month, status FROM social_insurance WHERE staff_no = :s ORDER BY insurance_month DESC LIMIT 1');
$siStmt->execute([':s' => $row['staff_no']]);
$si = $siStmt->fetch();

$historyStmt = $pdo->prepare('SELECT pay_month, gross_pay, net_pay FROM payroll WHERE staff_no = :s ORDER BY pay_month DESC LIMIT 4');
$historyStmt->execute([':s' => $row['staff_no']]);
$history = $historyStmt->fetchAll();

$gross = (float)$row['gross_pay'];
$siPart = (float)$row['social_insurance'];
$hfPart = (float)$row['housing_fund'];
$tax = (float)$row['tax'];
$net = (float)$row['net_pay'];

render_header('薪酬明细', 'payroll');
?>
<a class="back-link" href="/payroll.php">← 返回薪酬列表</a>

<div class="panel">
  <div class="panel-head">
    <h2><?= e($row['real_name']) ?> · <?= e($row['pay_month']) ?> 工资单</h2>
    <span class="tag <?= $row['pay_status'] === '已发放' ? 'tag-ok' : 'tag-warn' ?>"><?= e($row['pay_status']) ?></span>
  </div>
  <div class="panel-body">
    <dl class="detail-grid">
      <div class="detail-row"><dt>工号</dt><dd><?= e($row['staff_no']) ?></dd></div>
      <div class="detail-row"><dt>姓名</dt><dd><?= e($row['real_name']) ?></dd></div>
      <div class="detail-row"><dt>所属部门</dt><dd><?= e($row['department']) ?></dd></div>
      <div class="detail-row"><dt>工资月份</dt><dd><?= e($row['pay_month']) ?></dd></div>
      <div class="detail-row"><dt>发放日期</dt><dd><?= e($row['pay_date']) ?></dd></div>
      <div class="detail-row"><dt>发放状态</dt><dd><?= e($row['pay_status']) ?></dd></div>
    </dl>

    <div class="section-title">核算构成</div>
    <table class="table">
      <thead>
        <tr><th>项目</th><th class="num">金额（元）</th><th>说明</th></tr>
      </thead>
      <tbody>
        <tr><td>应发工资</td><td class="num"><?= e(number_format($gross, 2)) ?></td><td>含基本工资、岗位津贴与绩效</td></tr>
        <tr><td>社会保险（个人）</td><td class="num">-<?= e(number_format($siPart, 2)) ?></td><td>养老、医疗、失业个人缴纳部分</td></tr>
        <tr><td>住房公积金（个人）</td><td class="num">-<?= e(number_format($hfPart, 2)) ?></td><td>按缴费基数 6% 计提</td></tr>
        <tr><td>个人所得税</td><td class="num">-<?= e(number_format($tax, 2)) ?></td><td>累计预扣预缴法计算</td></tr>
        <tr><td><b>实发工资</b></td><td class="num"><b><?= e(number_format($net, 2)) ?></b></td><td>已代扣代缴各项费用</td></tr>
      </tbody>
    </table>

    <?php if ($si): ?>
      <div class="section-title">同期参保信息</div>
      <dl class="detail-grid">
        <div class="detail-row"><dt>参保城市</dt><dd><?= e($si['city']) ?></dd></div>
        <div class="detail-row"><dt>缴费基数</dt><dd class="money"><?= e(number_format((float)$si['base_amount'], 2)) ?> 元</dd></div>
        <div class="detail-row"><dt>企业部分</dt><dd class="money"><?= e(number_format((float)$si['company_part'], 2)) ?> 元</dd></div>
        <div class="detail-row"><dt>个人部分</dt><dd class="money"><?= e(number_format((float)$si['personal_part'], 2)) ?> 元</dd></div>
      </dl>
    <?php endif; ?>

    <div class="section-title">近月对比</div>
    <table class="table">
      <thead><tr><th>工资月份</th><th class="num">应发</th><th class="num">实发</th><th class="num">实发差额</th></tr></thead>
      <tbody>
      <?php foreach ($history as $h): ?>
        <tr>
          <td><?= e($h['pay_month']) ?></td>
          <td class="num"><?= e(number_format((float)$h['gross_pay'], 2)) ?></td>
          <td class="num"><?= e(number_format((float)$h['net_pay'], 2)) ?></td>
          <td class="num"><?= e(number_format((float)$h['net_pay'] - $net, 2)) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_footer();

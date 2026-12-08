<?php
/**
 * 博远人事管理平台 - 数据库连接与初始化
 * 首次访问时自动建表并写入基础数据
 */

declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dir = dirname(DB_PATH);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $isNew = !file_exists(DB_PATH) || filesize(DB_PATH) === 0;
    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    if ($isNew) {
        byhr_install_schema($pdo);
        byhr_seed_data($pdo);
    } else {
        // 数据库文件存在但结构缺失时补齐，避免空文件导致业务页报错
        $hasUsers = $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'users'")->fetchColumn();
        if ((int)$hasUsers === 0) {
            byhr_install_schema($pdo);
            byhr_seed_data($pdo);
        }
    }

    return $pdo;
}

function byhr_install_schema(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        display_name TEXT NOT NULL,
        role TEXT NOT NULL,
        created_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS employees (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        staff_no TEXT NOT NULL UNIQUE,
        real_name TEXT NOT NULL,
        gender TEXT NOT NULL,
        department TEXT NOT NULL,
        position TEXT NOT NULL,
        hire_date TEXT NOT NULL,
        status TEXT NOT NULL,
        phone TEXT NOT NULL,
        email TEXT NOT NULL,
        education TEXT NOT NULL,
        contract_end TEXT NOT NULL,
        remark TEXT NOT NULL DEFAULT ''
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS payroll (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        staff_no TEXT NOT NULL,
        real_name TEXT NOT NULL,
        department TEXT NOT NULL,
        pay_month TEXT NOT NULL,
        gross_pay REAL NOT NULL,
        social_insurance REAL NOT NULL,
        housing_fund REAL NOT NULL,
        tax REAL NOT NULL,
        net_pay REAL NOT NULL,
        pay_status TEXT NOT NULL,
        pay_date TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        staff_no TEXT NOT NULL,
        real_name TEXT NOT NULL,
        check_date TEXT NOT NULL,
        check_in TEXT NOT NULL,
        check_out TEXT NOT NULL,
        work_hours REAL NOT NULL,
        status TEXT NOT NULL,
        location TEXT NOT NULL DEFAULT ''
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS recruitments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        job_no TEXT NOT NULL UNIQUE,
        job_title TEXT NOT NULL,
        department TEXT NOT NULL,
        headcount INTEGER NOT NULL,
        hired_count INTEGER NOT NULL,
        status TEXT NOT NULL,
        channel TEXT NOT NULL,
        salary_range TEXT NOT NULL,
        publish_date TEXT NOT NULL,
        owner TEXT NOT NULL,
        requirement TEXT NOT NULL DEFAULT ''
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS leave_requests (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        request_no TEXT NOT NULL UNIQUE,
        staff_no TEXT NOT NULL,
        real_name TEXT NOT NULL,
        leave_type TEXT NOT NULL,
        start_time TEXT NOT NULL,
        end_time TEXT NOT NULL,
        days REAL NOT NULL,
        reason TEXT NOT NULL,
        status TEXT NOT NULL,
        approver TEXT NOT NULL,
        created_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS social_insurance (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        staff_no TEXT NOT NULL,
        real_name TEXT NOT NULL,
        city TEXT NOT NULL,
        base_amount REAL NOT NULL,
        company_part REAL NOT NULL,
        personal_part REAL NOT NULL,
        insurance_month TEXT NOT NULL,
        status TEXT NOT NULL,
        account_no TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        item_key TEXT NOT NULL UNIQUE,
        item_value TEXT NOT NULL,
        description TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )");
}

function byhr_seed_data(PDO $pdo): void
{
    $now = date('Y-m-d H:i:s');

    $userStmt = $pdo->prepare('INSERT INTO users (username, password, display_name, role, created_at) VALUES (?, ?, ?, ?, ?)');
    $userStmt->execute(['admin@boyuan-hr.cn', password_hash('Byhr@2026', PASSWORD_DEFAULT), '周慕云', '系统管理员', '2025-11-03 09:12:00']);
    $userStmt->execute(['hr.zhang@boyuan-hr.cn', password_hash('Byhr@2026', PASSWORD_DEFAULT), '张慧敏', '人事专员', '2025-11-05 10:20:00']);
    $userStmt->execute(['finance.wang@boyuan-hr.cn', password_hash('Byhr@2026', PASSWORD_DEFAULT), '王立群', '薪酬核算员', '2025-11-08 14:05:00']);

    $employees = [
        ['BY20260312', '陈书航', '男', '供应链运营部', '高级采购专员', '2023-07-10', '在职', '13861874250', 'chen.shuhang@boyuan-hr.cn', '本科', '2027-07-09', '负责华东区物料集采与供应商考核'],
        ['BY20250418', '李婉清', '女', '人力资源部', '招聘主管', '2022-03-14', '在职', '13915286634', 'li.wanqing@boyuan-hr.cn', '硕士', '2027-03-13', '统筹技术及职能岗位招聘'],
        ['BY20260503', '王振邦', '男', '财务部', '会计主管', '2021-09-01', '在职', '13775621198', 'wang.zhenbang@boyuan-hr.cn', '本科', '2026-08-31', '负责总账与月度结账'],
        ['BY20260617', '张慧敏', '女', '人力资源部', '薪酬绩效专员', '2024-02-19', '在职', '15161587342', 'zhang.huimin@boyuan-hr.cn', '本科', '2027-02-18', '薪酬核算与绩效数据维护'],
        ['BY20260109', '刘承宇', '男', '信息技术部', '前端开发工程师', '2024-05-06', '在职', '13806192347', 'liu.chengyu@boyuan-hr.cn', '本科', '2027-05-05', '人事系统前端迭代'],
        ['BY20260726', '赵曼云', '女', '市场拓展部', '客户成功经理', '2023-11-20', '在职', '15961845230', 'zhao.manyun@boyuan-hr.cn', '本科', '2026-11-19', '重点客户续约与交付跟进'],
        ['BY20250830', '孙志远', '男', '客户服务部', '服务运营专员', '2022-08-15', '在职', '13701258876', 'sun.zhiyuan@boyuan-hr.cn', '大专', '2026-08-14', '客服工单质检与升级处理'],
        ['BY20260421', '周慕云', '男', '信息技术部', '系统运维工程师', '2020-06-22', '在职', '13921367745', 'zhou.muyun@boyuan-hr.cn', '本科', '2026-06-21', '人事信息系统运维'],
        ['BY20260908', '吴梦洁', '女', '质量管理部', '质量工程师', '2024-09-02', '在职', '15852703468', 'wu.mengjie@boyuan-hr.cn', '硕士', '2027-09-01', '服务流程稽核与改进'],
        ['BY20260224', '徐嘉禾', '男', '供应链运营部', '仓储计划员', '2025-01-13', '在职', '13606184429', 'xu.jiahe@boyuan-hr.cn', '大专', '2028-01-12', '区域仓配计划编排'],
        ['BY20251006', '何思彤', '女', '行政管理部', '行政专员', '2023-04-03', '在职', '15906198233', 'he.sitong@boyuan-hr.cn', '本科', '2026-04-02', '办公用品与差旅事务'],
        ['BY20261111', '郑一鸣', '男', '市场拓展部', '渠道拓展专员', '2025-07-21', '试用期', '13812785460', 'zheng.yiming@boyuan-hr.cn', '本科', '2026-10-20', '无锡及周边渠道合作拓展'],
        ['BY20250112', '冯晓岚', '女', '财务部', '出纳', '2021-12-06', '在职', '13775246601', 'feng.xiaolan@boyuan-hr.cn', '大专', '2026-12-05', '资金收付与银行对账'],
        ['BY20260327', '蒋博文', '男', '信息技术部', '后端开发工程师', '2024-11-11', '在职', '15190263357', 'jiang.bowen@boyuan-hr.cn', '本科', '2027-11-10', '人事接口与数据服务开发'],
        ['BY20260814', '沈亦菲', '女', '客户服务部', '客户服务专员', '2025-03-17', '在职', '15861830922', 'shen.yifei@boyuan-hr.cn', '本科', '2028-03-16', '社保与合同咨询应答'],
        ['BY20250923', '韩沐辰', '男', '供应链运营部', '物流调度主管', '2022-06-28', '离职', '13706127785', 'han.muchen@boyuan-hr.cn', '本科', '2026-06-27', '已于 2026 年 6 月办理离职交接'],
        ['BY20260915', '袁清和', '男', '质量管理部', '体系审核专员', '2026-09-02', '试用期', '15861827401', 'yuan.qinghe@boyuan-hr.cn', '本科', '2029-09-01', '负责服务质量体系文件维护'],
        ['BY20260921', '郁可欣', '女', '客户服务部', '客户资料专员', '2026-09-15', '试用期', '15190274483', 'yu.kexin@boyuan-hr.cn', '大专', '2029-09-14', '客户档案整理与参保材料初核'],
    ];
    $empStmt = $pdo->prepare('INSERT INTO employees (staff_no, real_name, gender, department, position, hire_date, status, phone, email, education, contract_end, remark) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($employees as $row) {
        $empStmt->execute($row);
    }

    $payroll = [
        ['BY20260312', '陈书航', '供应链运营部', '2026-08', 15800.00, 1264.00, 948.00, 412.60, 13175.40, '已发放', '2026-09-10'],
        ['BY20250418', '李婉清', '人力资源部', '2026-08', 14600.00, 1168.00, 876.00, 356.20, 12199.80, '已发放', '2026-09-10'],
        ['BY20260503', '王振邦', '财务部', '2026-08', 17200.00, 1376.00, 1032.00, 578.40, 14213.60, '已发放', '2026-09-10'],
        ['BY20260617', '张慧敏', '人力资源部', '2026-08', 11200.00, 896.00, 672.00, 128.00, 9504.00, '已发放', '2026-09-10'],
        ['BY20260109', '刘承宇', '信息技术部', '2026-08', 13800.00, 1104.00, 828.00, 316.80, 11551.20, '已发放', '2026-09-10'],
        ['BY20260726', '赵曼云', '市场拓展部', '2026-08', 15400.00, 1232.00, 924.00, 396.00, 12848.00, '已发放', '2026-09-10'],
        ['BY20250830', '孙志远', '客户服务部', '2026-08', 8600.00, 688.00, 516.00, 30.60, 7365.40, '已发放', '2026-09-10'],
        ['BY20260421', '周慕云', '信息技术部', '2026-08', 16500.00, 1320.00, 990.00, 520.80, 13669.20, '已发放', '2026-09-10'],
        ['BY20260908', '吴梦洁', '质量管理部', '2026-08', 12600.00, 1008.00, 756.00, 226.80, 10609.20, '已发放', '2026-09-10'],
        ['BY20260224', '徐嘉禾', '供应链运营部', '2026-08', 9400.00, 752.00, 564.00, 61.20, 8022.80, '已发放', '2026-09-10'],
        ['BY20251006', '何思彤', '行政管理部', '2026-08', 8800.00, 704.00, 528.00, 34.20, 7533.80, '已发放', '2026-09-10'],
        ['BY20261111', '郑一鸣', '市场拓展部', '2026-08', 9800.00, 784.00, 588.00, 82.80, 8345.20, '已发放', '2026-09-10'],
        ['BY20250112', '冯晓岚', '财务部', '2026-08', 8200.00, 656.00, 492.00, 18.00, 7034.00, '已发放', '2026-09-10'],
        ['BY20260327', '蒋博文', '信息技术部', '2026-08', 14200.00, 1136.00, 852.00, 344.40, 11867.60, '已发放', '2026-09-10'],
        ['BY20260814', '沈亦菲', '客户服务部', '2026-08', 7600.00, 608.00, 456.00, 0.00, 6536.00, '已发放', '2026-09-10'],
        ['BY20260312', '陈书航', '供应链运营部', '2026-07', 15800.00, 1264.00, 948.00, 412.60, 13175.40, '已发放', '2026-08-10'],
        ['BY20250418', '李婉清', '人力资源部', '2026-07', 14600.00, 1168.00, 876.00, 356.20, 12199.80, '已发放', '2026-08-10'],
        ['BY20260503', '王振邦', '财务部', '2026-07', 17200.00, 1376.00, 1032.00, 578.40, 14213.60, '已发放', '2026-08-10'],
        ['BY20260109', '刘承宇', '信息技术部', '2026-09', 13800.00, 1104.00, 828.00, 316.80, 11551.20, '待发放', '2026-10-10'],
        ['BY20260421', '周慕云', '信息技术部', '2026-09', 16500.00, 1320.00, 990.00, 520.80, 13669.20, '待发放', '2026-10-10'],
        ['BY20260908', '吴梦洁', '质量管理部', '2026-09', 12600.00, 1008.00, 756.00, 226.80, 10609.20, '待发放', '2026-10-10'],
        ['BY20260726', '赵曼云', '市场拓展部', '2026-09', 15400.00, 1232.00, 924.00, 396.00, 12848.00, '待发放', '2026-10-10'],
    ];
    $payStmt = $pdo->prepare('INSERT INTO payroll (staff_no, real_name, department, pay_month, gross_pay, social_insurance, housing_fund, tax, net_pay, pay_status, pay_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($payroll as $row) {
        $payStmt->execute($row);
    }

    $attendance = [
        ['BY20260312', '陈书航', '2026-09-01', '08:52', '18:07', 8.25, '正常', '无锡总部'],
        ['BY20250418', '李婉清', '2026-09-01', '08:47', '18:32', 8.75, '正常', '无锡总部'],
        ['BY20260503', '王振邦', '2026-09-01', '09:12', '18:40', 8.47, '迟到', '无锡总部'],
        ['BY20260617', '张慧敏', '2026-09-01', '08:55', '18:15', 8.33, '正常', '无锡总部'],
        ['BY20260109', '刘承宇', '2026-09-01', '08:58', '19:22', 9.40, '正常', '无锡总部'],
        ['BY20260726', '赵曼云', '2026-09-01', '08:41', '18:03', 8.37, '正常', '客户现场'],
        ['BY20250830', '孙志远', '2026-09-01', '09:26', '18:11', 7.75, '迟到', '无锡总部'],
        ['BY20260421', '周慕云', '2026-09-02', '08:49', '18:56', 9.12, '正常', '无锡总部'],
        ['BY20260908', '吴梦洁', '2026-09-02', '08:53', '18:20', 8.45, '正常', '无锡总部'],
        ['BY20260224', '徐嘉禾', '2026-09-02', '08:50', '18:05', 8.25, '正常', '锡山仓储中心'],
        ['BY20251006', '何思彤', '2026-09-02', '09:05', '18:08', 8.05, '正常', '无锡总部'],
        ['BY20261111', '郑一鸣', '2026-09-02', '08:44', '18:37', 8.88, '正常', '无锡总部'],
        ['BY20250112', '冯晓岚', '2026-09-03', '08:46', '17:58', 8.20, '正常', '无锡总部'],
        ['BY20260327', '蒋博文', '2026-09-03', '08:51', '19:05', 9.23, '正常', '无锡总部'],
        ['BY20260814', '沈亦菲', '2026-09-03', '08:57', '18:12', 8.25, '正常', '无锡总部'],
        ['BY20260312', '陈书航', '2026-09-04', '08:55', '18:00', 8.08, '正常', '无锡总部'],
        ['BY20250418', '李婉清', '2026-09-04', '09:18', '18:45', 8.45, '迟到', '无锡总部'],
        ['BY20260503', '王振邦', '2026-09-07', '08:48', '18:29', 8.68, '正常', '无锡总部'],
        ['BY20260617', '张慧敏', '2026-09-07', '08:52', '18:10', 8.30, '正常', '无锡总部'],
        ['BY20260109', '刘承宇', '2026-09-08', '00:00', '00:00', 0.00, '年假', '无锡总部'],
        ['BY20260726', '赵曼云', '2026-09-08', '08:39', '18:48', 9.15, '正常', '客户现场'],
        ['BY20250830', '孙志远', '2026-09-09', '08:54', '18:06', 8.20, '正常', '无锡总部'],
    ];
    $attStmt = $pdo->prepare('INSERT INTO attendance (staff_no, real_name, check_date, check_in, check_out, work_hours, status, location) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($attendance as $row) {
        $attStmt->execute($row);
    }

    $recruitments = [
        ['RC202608001', '高级采购专员', '供应链运营部', 2, 1, '进行中', '智联招聘', '12K-16K', '2026-08-05', '李婉清', '五年以上制造业采购经验，熟悉供应商体系'],
        ['RC202608002', '薪酬绩效专员', '人力资源部', 1, 1, '已到岗', '内部推荐', '10K-13K', '2026-08-11', '李婉清', '熟悉薪酬核算与绩效考核流程'],
        ['RC202608003', '前端开发工程师', '信息技术部', 2, 0, '进行中', 'BOSS直聘', '13K-18K', '2026-08-18', '李婉清', 'Vue 或 React 两年以上经验'],
        ['RC202608004', '客户成功经理', '市场拓展部', 1, 0, '进行中', '猎聘网', '14K-19K', '2026-08-22', '赵曼云', '有人力资源服务行业客户经验优先'],
        ['RC202609005', '仓储计划员', '供应链运营部', 1, 0, '暂停', '智联招聘', '8K-11K', '2026-09-01', '李婉清', '熟悉 WMS 与区域仓配计划'],
        ['RC202609006', '质量工程师', '质量管理部', 1, 1, '已到岗', '校园招聘', '11K-15K', '2026-09-03', '吴梦洁', '服务流程稽核经验，接受应届硕士'],
        ['RC202609007', '行政专员', '行政管理部', 1, 0, '已关闭', '内部推荐', '7K-9K', '2026-09-08', '何思彤', '办公事务与活动组织'],
        ['RC202609008', '数据标注专员', '信息技术部', 3, 1, '进行中', '校企合作', '6K-8K', '2026-09-12', '蒋博文', '细致耐心，可接受轮岗'],
    ];
    $recStmt = $pdo->prepare('INSERT INTO recruitments (job_no, job_title, department, headcount, hired_count, status, channel, salary_range, publish_date, owner, requirement) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($recruitments as $row) {
        $recStmt->execute($row);
    }

    $leaves = [
        ['LV20260826001', 'BY20260109', '刘承宇', '年假', '2026-09-08 09:00', '2026-09-08 18:00', 1.0, '家中有事需要处理', '已通过', '王振邦', '2026-08-26 10:12:00'],
        ['LV20260827002', 'BY20250830', '孙志远', '事假', '2026-09-10 09:00', '2026-09-11 18:00', 2.0, '办理房屋过户手续', '已通过', '李婉清', '2026-08-27 14:36:00'],
        ['LV20260828003', 'BY20260814', '沈亦菲', '病假', '2026-09-02 09:00', '2026-09-03 18:00', 2.0, '感冒发热，医院开具病假单', '已通过', '张慧敏', '2026-08-28 08:55:00'],
        ['LV20260901004', 'BY20261111', '郑一鸣', '调休', '2026-09-15 09:00', '2026-09-15 18:00', 1.0, '周末渠道活动加班调休', '审批中', '李婉清', '2026-09-01 16:20:00'],
        ['LV20260902005', 'BY20260726', '赵曼云', '年假', '2026-09-21 09:00', '2026-09-25 18:00', 5.0, '国庆前错峰出行', '审批中', '周慕云', '2026-09-02 11:08:00'],
        ['LV20260903006', 'BY20260224', '徐嘉禾', '事假', '2026-09-12 13:00', '2026-09-12 18:00', 0.5, '子女家长会', '已驳回', '陈书航', '2026-09-03 09:41:00'],
        ['LV20260904007', 'BY20260908', '吴梦洁', '婚假', '2026-09-28 09:00', '2026-10-04 18:00', 7.0, '登记结婚，申请婚假', '审批中', '周慕云', '2026-09-04 15:02:00'],
        ['LV20260905008', 'BY20251006', '何思彤', '年假', '2026-09-17 09:00', '2026-09-18 18:00', 2.0, '陪同家人体检', '已通过', '周慕云', '2026-09-05 10:27:00'],
        ['LV20260906009', 'BY20260327', '蒋博文', '病假', '2026-09-09 09:00', '2026-09-09 18:00', 1.0, '牙科手术复诊', '已通过', '周慕云', '2026-09-06 13:44:00'],
        ['LV20260907010', 'BY20260312', '陈书航', '调休', '2026-09-19 09:00', '2026-09-19 18:00', 1.0, '供应商驻场加班调休', '审批中', '李婉清', '2026-09-07 09:18:00'],
    ];
    $leaveStmt = $pdo->prepare('INSERT INTO leave_requests (request_no, staff_no, real_name, leave_type, start_time, end_time, days, reason, status, approver, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($leaves as $row) {
        $leaveStmt->execute($row);
    }

    $social = [
        ['BY20260312', '陈书航', '无锡', 15800.00, 3792.00, 1264.00, '2026-08', '正常参保', 'WXSI202300712'],
        ['BY20250418', '李婉清', '无锡', 14600.00, 3504.00, 1168.00, '2026-08', '正常参保', 'WXSI202200314'],
        ['BY20260503', '王振邦', '无锡', 17200.00, 4128.00, 1376.00, '2026-08', '正常参保', 'WXSI202100901'],
        ['BY20260617', '张慧敏', '无锡', 11200.00, 2688.00, 896.00, '2026-08', '正常参保', 'WXSI202400219'],
        ['BY20260109', '刘承宇', '无锡', 13800.00, 3312.00, 1104.00, '2026-08', '正常参保', 'WXSI202400506'],
        ['BY20260726', '赵曼云', '无锡', 15400.00, 3696.00, 1232.00, '2026-08', '正常参保', 'WXSI202301120'],
        ['BY20250830', '孙志远', '江阴', 8600.00, 2064.00, 688.00, '2026-08', '正常参保', 'JYSI202200815'],
        ['BY20260421', '周慕云', '无锡', 16500.00, 3960.00, 1320.00, '2026-08', '正常参保', 'WXSI202000622'],
        ['BY20260908', '吴梦洁', '无锡', 12600.00, 3024.00, 1008.00, '2026-08', '正常参保', 'WXSI202409002'],
        ['BY20260224', '徐嘉禾', '宜兴', 9400.00, 2256.00, 752.00, '2026-08', '正常参保', 'YXSI202501013'],
        ['BY20251006', '何思彤', '无锡', 8800.00, 2112.00, 704.00, '2026-08', '正常参保', 'WXSI202304003'],
        ['BY20261111', '郑一鸣', '无锡', 9800.00, 2352.00, 784.00, '2026-09', '待申报', 'WXSI202507210'],
        ['BY20250112', '冯晓岚', '无锡', 8200.00, 1968.00, 656.00, '2026-08', '正常参保', 'WXSI202112006'],
        ['BY20260327', '蒋博文', '无锡', 14200.00, 3408.00, 1136.00, '2026-08', '正常参保', 'WXSI202411110'],
        ['BY20260814', '沈亦菲', '无锡', 7600.00, 1824.00, 608.00, '2026-09', '待申报', 'WXSI202503170'],
        ['BY20250923', '韩沐辰', '无锡', 11000.00, 2640.00, 880.00, '2026-08', '已停保', 'WXSI202206280'],
    ];
    $siStmt = $pdo->prepare('INSERT INTO social_insurance (staff_no, real_name, city, base_amount, company_part, personal_part, insurance_month, status, account_no) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($social as $row) {
        $siStmt->execute($row);
    }

    $settings = [
        ['company_name', '无锡博远人力资源服务有限公司', '企业全称', '2026-09-01 09:00:00'],
        ['company_short', '博远人事', '企业简称', '2026-09-01 09:00:00'],
        ['social_city_default', '无锡', '默认参保城市', '2026-09-01 09:00:00'],
        ['payroll_day', '10', '每月发薪日', '2026-09-01 09:00:00'],
        ['work_start', '09:00', '标准上班时间', '2026-09-01 09:00:00'],
        ['work_end', '18:00', '标准下班时间', '2026-09-01 09:00:00'],
        ['annual_leave_days', '5', '基础年假天数', '2026-09-01 09:00:00'],
        ['contract_alert_days', '60', '合同到期提醒提前天数', '2026-09-01 09:00:00'],
        ['notification_email', 'hr@boyuan-hr.cn', '业务通知邮箱', '2026-09-01 09:00:00'],
    ];
    $setStmt = $pdo->prepare('INSERT INTO settings (item_key, item_value, description, updated_at) VALUES (?, ?, ?, ?)');
    foreach ($settings as $row) {
        $setStmt->execute($row);
    }
}

<?php
/**
 * 博远人事管理平台 - 退出登录
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

logout();
header('Location: /index.php');
exit;

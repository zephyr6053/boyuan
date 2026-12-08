@echo off
chcp 65001 >nul
cd /d "%~dp0"
echo ============================================
echo   博远人事管理平台
echo ============================================
echo   主站地址      http://127.0.0.1:8401
echo   社保联调网关  http://127.0.0.1:8402
echo ============================================
start "" /b "..\php81\php.exe" -S 127.0.0.1:8401 -t public
start "" /b "..\php81\php.exe" -S 127.0.0.1:8402 -t "..\partner-byhr-bridge\public"
echo 服务已启动，关闭本窗口不会停止进程。
echo 如需停止，请在任务管理器中结束对应 php.exe 进程。
pause

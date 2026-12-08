#!/usr/bin/env bash
# 博远人事管理平台 - 启动主站与社保联调网关

set -u
cd "$(dirname "$0")"

php_bin="../php81/php.exe"
if [ ! -f "$php_bin" ]; then
  php_bin="php"
fi

echo "============================================"
echo "  博远人事管理平台"
echo "============================================"
echo "  主站地址      http://127.0.0.1:8401"
echo "  社保联调网关  http://127.0.0.1:8402"
echo "============================================"

"$php_bin" -S 127.0.0.1:8401 -t public &
pid_main=$!

"$php_bin" -S 127.0.0.1:8402 -t "../partner-byhr-bridge/public" &
pid_bridge=$!

trap 'kill "$pid_main" "$pid_bridge" 2>/dev/null' INT TERM
wait

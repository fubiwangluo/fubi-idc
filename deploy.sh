#!/usr/bin/env bash
# 将当前目录代码同步到站点目录，保留 .env、storage、runtime 与上传文件。
# 用法：bash deploy.sh [/www/wwwroot/fubi-demo]
set -euo pipefail

SRC="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DST="${1:-/www/wwwroot/fubi-demo}"

if ! command -v rsync >/dev/null 2>&1; then
    echo "未找到 rsync，请先安装 rsync。" >&2
    exit 1
fi

mkdir -p "$DST"

rsync -a \
    --exclude='.env' \
    --exclude='.git/' \
    --exclude='runtime/' \
    --exclude='storage/' \
    --exclude='public/uploads/' \
    --exclude='install/' \
    "$SRC/" "$DST/"

mkdir -p "$DST/runtime" "$DST/storage" "$DST/public/uploads"
chmod -R 775 "$DST/runtime" "$DST/storage" "$DST/public/uploads" 2>/dev/null || true

echo "代码已同步到 $DST"
echo "请确认 $DST/.env 已配置数据库与 APP_KEY，并按需重启 PHP-FPM。"

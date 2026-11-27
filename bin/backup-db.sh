#!/usr/bin/env bash
# 数据库每日备份。默认读取当前用户 ~/.my.cnf 中的 MySQL 凭据。
# 用法：DB_NAME=fubi_demo BACKUP_DIR=/www/backups/db bash bin/backup-db.sh
set -euo pipefail

DB_NAME="${DB_NAME:-fubi_demo}"
DIR="${BACKUP_DIR:-$HOME/backups/db}"
KEEP_DAYS="${KEEP_DAYS:-7}"

mkdir -p "$DIR"
OUT="$DIR/${DB_NAME}_$(date +%Y%m%d_%H%M%S).sql.gz"

mysqldump \
    --default-character-set=utf8mb4 \
    --single-transaction \
    --quick \
    --routines \
    --events \
    "$DB_NAME" | gzip -c > "$OUT"

if ! gzip -t "$OUT"; then
    echo "备份文件校验失败：$OUT" >&2
    exit 1
fi

find "$DIR" -type f -name "${DB_NAME}_*.sql.gz" -mtime +"$KEEP_DAYS" -delete
echo "备份完成：$OUT"

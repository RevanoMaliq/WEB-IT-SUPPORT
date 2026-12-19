#!/usr/bin/env bash
# Backup harian Smile IT Center: database + file lampiran + .env (berisi APP_KEY & VAULT_KEY)
# Pemakaian : sudo -u www-data /var/www/smile-it-center/scripts/backup.sh
# Cron      : 30 1 * * * /var/www/smile-it-center/scripts/backup.sh >> /var/log/smileit-backup.log 2>&1
set -euo pipefail

APP_DIR="${APP_DIR:-$(cd "$(dirname "$0")/.." && pwd)}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/smile-it-center}"
KEEP_DAYS="${KEEP_DAYS:-30}"
STAMP="$(date +%Y%m%d-%H%M%S)"

# Ambil kredensial DB dari .env
env_get() { grep -E "^$1=" "$APP_DIR/.env" | tail -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }
DB_HOST="$(env_get DB_HOST)"; DB_PORT="$(env_get DB_PORT)"; DB_NAME="$(env_get DB_DATABASE)"
DB_USER="$(env_get DB_USERNAME)"; DB_PASS="$(env_get DB_PASSWORD)"

mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"
TARGET="$BACKUP_DIR/smileit-$STAMP"
mkdir -p "$TARGET"

# 1. Database (password lewat file sementara agar tidak terlihat di daftar proses)
CNF="$(mktemp)"; chmod 600 "$CNF"
printf "[client]\nuser=%s\npassword=%s\nhost=%s\nport=%s\n" "$DB_USER" "$DB_PASS" "$DB_HOST" "${DB_PORT:-3306}" > "$CNF"
mysqldump --defaults-extra-file="$CNF" --single-transaction --routines --no-tablespaces "$DB_NAME" | gzip > "$TARGET/database.sql.gz"
rm -f "$CNF"

# 2. File lampiran, foto, gambar KB
tar -czf "$TARGET/storage-private.tar.gz" -C "$APP_DIR/storage/app" private

# 3. .env (WAJIB: tanpa VAULT_KEY isi vault tidak dapat dibuka)
cp "$APP_DIR/.env" "$TARGET/env.backup"
chmod -R go-rwx "$TARGET"

# 4. Hapus backup lama
find "$BACKUP_DIR" -maxdepth 1 -type d -name 'smileit-*' -mtime +"$KEEP_DAYS" -exec rm -rf {} +

echo "[$(date '+%F %T')] Backup selesai: $TARGET ($(du -sh "$TARGET" | cut -f1))"

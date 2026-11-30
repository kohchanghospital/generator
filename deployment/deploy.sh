#!/bin/bash
# Generator auto deploy — รันเป็น hospitaldeploy ผ่าน kohchang-generator-deploy.service (timer ทุก 1 นาที)
# ดึง origin/main ถ้ามี commit ใหม่: maintenance -> build -> backup DB -> migrate -> up -> health check
# ถ้าขั้นใดล้มเหลว จะย้อนโค้ดกลับ commit เดิมอัตโนมัติ (ไม่ย้อน DB อัตโนมัติ แต่มี backup ไว้ให้)
#
#   deploy.sh           deploy เมื่อ main มี commit ใหม่
#   deploy.sh --force   build/deploy commit ปัจจุบันซ้ำ (ใช้ครั้งแรก หรือหลังแก้ .env)
set -Eeuo pipefail

APP=${APP:-/var/www/html/generator}
BRANCH=${BRANCH:-main}
STATE=${STATE:-/var/lib/kohchang-generator-deploy}
HEALTH_URL=${HEALTH_URL:-https://103.10.231.40/generator/login}
HEALTH_RESOLVE=${HEALTH_RESOLVE:-103.10.231.40:443:127.0.0.1}
KEEP_BACKUPS=${KEEP_BACKUPS:-30}

export HOME=${HOME_DIR:-/home/hospitaldeploy}
export COMPOSER_NO_INTERACTION=1 COMPOSER_ALLOW_SUPERUSER=0
export GIT_TERMINAL_PROMPT=0   # repo เป็น public ดึงผ่าน https ไม่ต้องใช้ key

log() { echo "[$(date '+%F %T')] $*"; }

mkdir -p "$STATE/backups"
exec 9>"$STATE/deploy.lock"
flock -n 9 || { log "another deploy is running; skip"; exit 0; }

cd "$APP"
git fetch -q origin "$BRANCH"
old=$(git rev-parse HEAD)
new=$(git rev-parse "origin/$BRANCH")

if [ "$old" = "$new" ] && [ "${1:-}" != "--force" ]; then
  exit 0   # ไม่มีอะไรใหม่ (เงียบไว้ ไม่ให้ log รก)
fi

ts=$(date +%Y%m%d-%H%M%S)
log "generator: ${old:0:7} -> ${new:0:7}"

env_val() { grep -E "^$1=" "$APP/.env" | tail -1 | cut -d= -f2- | sed -e 's/^"\(.*\)"$/\1/' -e "s/^'\(.*\)'$/\1/"; }

backup_db() {
  local cnf="$STATE/.my.cnf" out="$STATE/backups/db-$ts-${old:0:7}.sql.gz"
  (umask 077; printf '[client]\nhost=%s\nport=%s\nuser=%s\npassword="%s"\n' \
    "$(env_val DB_HOST)" "$(env_val DB_PORT)" "$(env_val DB_USERNAME)" "$(env_val DB_PASSWORD)" > "$cnf")
  mysqldump --defaults-extra-file="$cnf" --single-transaction --routines --no-tablespaces "$(env_val DB_DATABASE)" | gzip > "$out"
  rm -f "$cnf"
  log "db backup: $out"
  ls -1t "$STATE"/backups/db-*.sql.gz 2>/dev/null | tail -n +$((KEEP_BACKUPS + 1)) | xargs -r rm -f
}

build() {
  composer install --no-dev --optimize-autoloader --no-progress --quiet
  npm ci --no-audit --no-fund --loglevel=error
  npm run build --silent
  rm -f public/hot
  php artisan optimize:clear -q
  php artisan config:cache -q
  php artisan route:cache -q
  php artisan view:cache -q
}

health() {
  local code=""
  for _ in 1 2 3 4 5; do
    # -k เฉพาะเรียก loopback ของเครื่องตัวเอง (ใบรับรองเดียวกับ hospital-https)
    code=$(curl -sk -o /dev/null -w '%{http_code}' --max-time 10 --resolve "$HEALTH_RESOLVE" "$HEALTH_URL" || true)
    [ "$code" = 200 ] && return 0
    sleep 3
  done
  log "health check failed (HTTP $code)"
  return 1
}

rollback() {
  log "ROLLBACK -> ${old:0:7}"
  git reset -q --hard "$old"
  build || log "rollback build failed; check manually"
  php artisan up -q || true
  log "code rolled back. DB was NOT restored; backup is in $STATE/backups if a migration must be undone"
}

trap 'log "deploy failed at line $LINENO"; rollback; exit 1' ERR

# เก็บสิ่งที่มีคนแก้ตรงบนเซิร์ฟเวอร์ไว้ก่อน ไม่ให้หายเงียบ ๆ
if ! git diff --quiet HEAD; then
  git diff HEAD > "$STATE/backups/local-changes-$ts.patch"
  log "saved local server changes to backups/local-changes-$ts.patch"
fi

php artisan down --retry=15 --refresh=15 -q || true
git reset -q --hard "$new"
build
backup_db
php artisan migrate --force --no-interaction
php artisan up -q

trap - ERR
if ! health; then
  rollback
  exit 1
fi

echo "$new" > "$STATE/current"
log "generator: deployed ${new:0:7}"

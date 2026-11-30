#!/bin/bash
# ติดตั้ง auto deploy + HTTPS ของ Generator บน Genarat (ครั้งเดียว) — รันเป็น root จากโฟลเดอร์ที่มีไฟล์เหล่านี้
#   bash install.sh
# สิ่งที่ทำ (ทุกไฟล์ที่แก้จะ backup ก่อน และ nginx -t ไม่ผ่านจะคืนค่าเดิม):
#   1) โอนเจ้าของโค้ด /var/www/html/generator ให้ hospitaldeploy:nginx + SELinux rw ให้ storage/bootstrap/cache
#   2) PHP-FPM pool เฉพาะ kohchang-generator (user hospitaldeploy เหมือน hospital-api)
#   3) .env: production, ปิด debug, APP_URL https, cookie เฉพาะ /generator
#   4) nginx: เพิ่ม /generator/ ใน hospital-https.conf และให้ http://.../generator redirect ไป https
#   5) ติดตั้ง deploy.sh + systemd service/timer (timer ยังไม่เปิดจนกว่าจะสั่ง)
set -Eeuo pipefail
cd "$(dirname "$0")"
[ "$(id -u)" = 0 ] || { echo "run as root"; exit 1; }

APP=/var/www/html/generator
PUBLIC_URL=https://103.10.231.40/generator
HTTPS_CONF=/etc/nginx/conf.d/hospital-https.conf
HTTP_CONF=/etc/nginx/conf.d/default.conf
TS=$(date +%Y%m%d-%H%M%S)
BK=/root/generator-install-backup-$TS

log() { echo "[install] $*"; }
mkdir -p "$BK"
cp -a "$HTTPS_CONF" "$HTTP_CONF" "$APP/.env" "$BK/"
log "backups in $BK"

# ---------- 1) ownership + SELinux ----------
chown -R hospitaldeploy:nginx "$APP"
chmod -R u+rwX,g+rX,g-w,o-rwx "$APP"
chmod 640 "$APP/.env"
for d in storage bootstrap/cache; do
  semanage fcontext -l -C | grep -qF "$APP/$d(/.*)?" || semanage fcontext -a -t httpd_sys_rw_content_t "$APP/$d(/.*)?"
done
restorecon -R "$APP"
log "ownership + selinux done"

# ---------- 2) PHP-FPM pool ----------
install -o root -g root -m 644 kohchang-generator-fpm.conf /etc/php-fpm.d/kohchang-generator.conf
php-fpm -t
systemctl reload php-fpm
for _ in 1 2 3 4 5; do [ -S /run/php-fpm/kohchang-generator.sock ] && break; sleep 1; done
[ -S /run/php-fpm/kohchang-generator.sock ] || { echo "fpm socket missing"; exit 1; }
log "php-fpm pool ready"

# ---------- 3) .env ----------
set_env() {   # set_env KEY VALUE  (แทนที่ถ้ามี เพิ่มท้ายไฟล์ถ้าไม่มี)
  if grep -qE "^$1=" "$APP/.env"; then sed -i "s|^$1=.*|$1=$2|" "$APP/.env"; else echo "$1=$2" >> "$APP/.env"; fi
}
set_env APP_ENV production
set_env APP_DEBUG false
set_env APP_URL "$PUBLIC_URL"
set_env SESSION_PATH /generator
set_env SESSION_COOKIE generator_session
set_env SESSION_SECURE_COOKIE true
set_env LOG_LEVEL warning
log ".env updated"

# ---------- 4) nginx ----------
restore_nginx() { cp -a "$BK/$(basename "$HTTPS_CONF")" "$HTTPS_CONF"; cp -a "$BK/$(basename "$HTTP_CONF")" "$HTTP_CONF"; echo "nginx config restored"; }
python3 - "$HTTPS_CONF" "$HTTP_CONF" <<'PY'
import sys, re
https_p, http_p = sys.argv[1], sys.argv[2]

# HTTPS: แทรก location ก่อน "location / { return 404; }" (catch-all ท้ายสุด)
s = open(https_p, encoding='utf-8').read()
if 'location ^~ /generator/' not in s:
    marker = '    location / {\n        return 404;'
    assert s.count(marker) == 1, 'https marker not found exactly once'
    s = s.replace(marker, open('nginx-generator.conf', encoding='utf-8').read() + marker)
    s = s.replace('    # Do not expose Generator, phpMyAdmin or other apps over HTTPS.\n',
                  '    # Do not expose phpMyAdmin or other apps over HTTPS (Generator below is approved).\n')
    open(https_p, 'w', encoding='utf-8').write(s)

# HTTP (default.conf มีภาษาไทย encoding เดิม จึงแก้ระดับ bytes): /generator -> redirect https
b = open(http_p, 'rb').read()
old = re.compile(rb'    location /generator \{\n        alias /var/www/html/generator/public;.*?\n    \}\n', re.S)
if b'return 301 https://103.10.231.40$request_uri' not in b:
    m = old.findall(b)
    assert len(m) == 1, 'http /generator block not found exactly once'
    b = old.sub(b'    location /generator {\n        return 301 https://103.10.231.40$request_uri;\n    }\n', b, count=1)
    open(http_p, 'wb').write(b)
PY
if ! nginx -t; then restore_nginx; exit 1; fi
systemctl reload nginx
log "nginx reloaded"

# ---------- 5) deploy service ----------
install -d -o root -g root -m 755 /opt/kohchang-generator-deploy
install -o root -g root -m 755 deploy.sh /opt/kohchang-generator-deploy/deploy.sh
install -d -o hospitaldeploy -g hospitaldeploy -m 700 /var/lib/kohchang-generator-deploy
install -o root -g root -m 644 kohchang-generator-deploy.service kohchang-generator-deploy.timer /etc/systemd/system/
systemctl daemon-reload
log "installed. first deploy:  systemctl start kohchang-generator-deploy.service  (or run deploy.sh --force as hospitaldeploy)"
log "then enable timer:        systemctl enable --now kohchang-generator-deploy.timer"

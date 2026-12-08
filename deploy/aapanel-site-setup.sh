#!/usr/bin/env bash
# Menyiapkan satu situs Laravel di aaPanel/Nginx: rewrite, izin folder, cache.
# Pemakaian (sebagai root):  bash deploy/aapanel-site-setup.sh <domain> [user-web]
# Contoh:                    bash deploy/aapanel-site-setup.sh ppmp.polipangkep.id www
set -euo pipefail

DOMAIN="${1:?Isi domain, mis. ppmp.polipangkep.id}"
WEBUSER="${2:-www}"
APP="/home/wwwroot/${DOMAIN}"
REWRITE="/www/server/panel/vhost/rewrite/${DOMAIN}.conf"

[ -d "$APP" ] || { echo "Folder $APP tidak ada"; exit 1; }

echo "== Rewrite Laravel: $REWRITE"
cat > "$REWRITE" <<'EOF'
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
EOF

echo "== Izin folder untuk user $WEBUSER"
cd "$APP"
chown -R "$WEBUSER":"$WEBUSER" storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
if [ -d database ]; then
    chown -R "$WEBUSER":"$WEBUSER" database
    chmod 775 database
    [ -f database/database.sqlite ] && chmod 664 database/database.sqlite
fi

echo "== Storage link dan cache"
php artisan storage:link 2>/dev/null || true
php artisan optimize:clear

echo "== Muat ulang Nginx"
nginx -t
systemctl reload nginx

echo "== Uji"
curl -sI "http://${DOMAIN}/login" | head -1
echo "Catatan: Running directory situs di aaPanel harus /public."

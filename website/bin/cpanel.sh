#!/bin/bash
# Pasang laman staging di cPanel tanpa Terminal. Jalankan melalui Cron Jobs setiap minit:
#   /bin/bash /home/NAMA/muarailmu-staging/bin/cpanel.sh nama@contoh.com "Nama Pemilik"
# Selamat diulang. Selepas berjaya ia tidak membuat apa-apa lagi; buang cron itu.
# Hasil: storage/logs/pasang.txt
set -u

emel="${1:-}"
nama="${2:-Pemilik}"
app="$(cd "$(dirname "$0")/.." && pwd -P)"
php="${PHP_CLI:-/usr/local/bin/ea-php84}"
web="${WEB_ROOT:-$HOME/public_html/staging.muarailmu.com}"
log="$app/storage/logs/pasang.txt"
siap="$app/storage/app/private/.pasang-siap"
kunci="$app/storage/framework/pasang.lock"

[ -e "$siap" ] && exit 0
mkdir "$kunci" 2>/dev/null || exit 0 # larian sebelumnya belum selesai
trap 'rmdir "$kunci"' EXIT

# Log ini mengandungi kata laluan sementara, jadi hanya pemilik akaun boleh membacanya.
: > "$log" && chmod 600 "$log"
exec >> "$log" 2>&1

gagal() {
    echo "BELUM SIAP: $1"
    echo "Skrip mencuba lagi pada minit berikutnya."
    exit 1
}

pautkan() {
    [ "$(readlink "$web")" = "$app/public" ] && return 0
    if [ -e "$web" ] || [ -L "$web" ]; then
        mv "$web" "$HOME/staging-folder-asal-$(date +%Y%m%d%H%M%S)" || return 1
    fi
    ln -s "$app/public" "$web"
}

date
cd "$app" || gagal "folder aplikasi tidak ditemui"
case "$emel" in
    *=* | '') gagal "tulis emel pemilik terus selepas cpanel.sh, contohnya: cpanel.sh nama@contoh.com \"Nama\"" ;;
    ?*@?*.?*) ;;
    *) gagal "emel pemilik dalam arahan cron tidak sah" ;;
esac
[ -f .env ] || gagal "salin .env.staging.example kepada .env dan isi dahulu"
grep -Eq '^APP_ENV="?staging"?[[:space:]]*$' .env || gagal "tetapkan APP_ENV=staging dalam .env. Jangan guna .env dari komputer pembangunan"
[ -x "$php" ] || gagal "PHP tidak ditemui di $php"

# Larian yang gagal separuh jalan meninggalkan cache tetapan lama.
"$php" artisan config:clear --no-ansi > /dev/null
"$php" artisan app:install --no-ansi || gagal "lihat baris GAGAL di atas"
"$php" artisan db:seed --class=DemoSeeder --force --no-ansi || gagal "data contoh tidak dapat dimasukkan"
pautkan || gagal "folder subdomain tidak dapat dipautkan"
"$php" artisan staff:owner "$emel" "$nama" --jana --no-ansi || gagal "akaun pemilik tidak dapat dicipta"

touch "$siap"
echo "SIAP. Salin kata laluan di atas, padam fail ini, dan buang cron pemasangan."

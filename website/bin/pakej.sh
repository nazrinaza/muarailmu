#!/usr/bin/env bash
# Bina zip untuk cPanel. Guna: bin/pakej.sh staging   (atau: produksi)
# Zip tidak mengandungi .env, pangkalan data, log atau gambar yang dimuat naik.
set -euo pipefail

jenis="${1:-staging}"
case "$jenis" in
    staging) nama="muarailmu-staging" ;;
    produksi) nama="muarailmu" ;;
    *) echo "Guna: bin/pakej.sh staging|produksi" >&2; exit 1 ;;
esac

akar="$(cd "$(dirname "$0")/.." && pwd)"
kerja="$(mktemp -d)"
trap 'rm -rf "$kerja"' EXIT
destinasi="$akar/../dist"
zip="$destinasi/$nama-$(date +%Y%m%d-%H%M).zip"
mkdir -p "$destinasi" "$kerja/$nama"

cd "$akar"
npm run build
php artisan test

# Senarai yang dibenarkan: fail baharu di akar projek tidak masuk secara tidak sengaja.
cp -R app artisan bootstrap composer.json composer.lock config database lang public resources routes "$kerja/$nama/"
cp .env.staging.example .env.example "$kerja/$nama/"
mkdir "$kerja/$nama/bin" && cp bin/cpanel.sh "$kerja/$nama/bin/"

cd "$kerja/$nama"
rm -rf public/storage public/hot
rm -f database/*.sqlite* bootstrap/cache/*.php
find . -name .DS_Store -delete
mkdir -p storage/app/{private,public} storage/framework/{cache/data,sessions,views} storage/logs
for folder in storage/app/{private,public} storage/framework/{cache/data,sessions,views} storage/logs; do touch "$folder/.gitkeep"; done

composer install --no-dev --optimize-autoloader --no-interaction --quiet
rm -f bootstrap/cache/config.php bootstrap/cache/routes-*.php bootstrap/cache/events.php

# Berhenti jika ada yang sulit terikut.
if find . \( -name .env -o -name '*.sqlite' -o -name '*.log' -o -name auth.json \) -not -path './vendor/*' | grep -q .; then
    echo "Fail sulit ditemui dalam pakej. Zip tidak dibuat." >&2
    exit 1
fi

# Setiap nilai rahsia dalam .env tempatan tidak boleh muncul di mana-mana dalam pakej.
while IFS='=' read -r kunci nilai; do
    nilai="${nilai%\"}"; nilai="${nilai#\"}"
    case "$kunci" in
        APP_KEY|DB_PASSWORD|MAIL_PASSWORD|STAGING_PASSWORD|SECUREPAY_UID|SECUREPAY_TOKEN|SECUREPAY_CHECKSUM_TOKEN)
            if [ "${#nilai}" -ge 8 ] && grep -rqF -- "$nilai" .; then
                echo "Nilai $kunci ditemui dalam pakej. Zip tidak dibuat." >&2
                exit 1
            fi ;;
    esac
done < "$akar/.env"

cd ..
zip -qr "$zip" "$nama"
echo "Siap: $(cd "$destinasi" && pwd)/$(basename "$zip") ($(du -h "$zip" | cut -f1))"

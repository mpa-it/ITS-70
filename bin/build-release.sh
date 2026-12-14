#!/usr/bin/env bash
# Membangun paket rilis (zip) untuk diunggah ke Hostinger.
# Tidak menyertakan rahasia (app_local.php, .env), tes, dev-dependency, DB, atau log.
# Pakai: bin/build-release.sh [keluaran.zip]
set -euo pipefail
cd "$(dirname "$0")/.."
OUT="$(realpath -m "${1:-release-$(git rev-parse --short HEAD).zip}")"
STAGE="$(mktemp -d)"
trap 'rm -rf "${STAGE:?}"' EXIT

git ls-files -z -- bin config plugins resources src templates webroot index.php composer.json composer.lock \
  | grep -zv -e '^config/app_local.php$' -e '^config/\.env' | xargs -0 -I{} cp --parents {} "$STAGE"
mkdir -p "$STAGE"/{logs,tmp/cache/models,tmp/cache/persistent,tmp/cache/views,tmp/sessions,tmp/tests,storage/private}
touch "$STAGE"/logs/.gitkeep "$STAGE"/tmp/.gitkeep "$STAGE"/storage/.gitkeep
( cd "$STAGE" && composer install --no-dev --no-scripts --optimize-autoloader --no-interaction --no-progress -q )
# Pengaman: paket produksi harus berjalan di PHP 8.2 (target Hostinger)
if grep -q "PHP_VERSION_ID >= 8[0-9][0-9][0-9][0-9]" "$STAGE/vendor/composer/platform_check.php" \
   && ! grep -q "PHP_VERSION_ID >= 80[0-2][0-9][0-9]" "$STAGE/vendor/composer/platform_check.php"; then
  grep -m1 'PHP_VERSION_ID' "$STAGE/vendor/composer/platform_check.php" >&2
  echo "GAGAL: dependensi produksi membutuhkan PHP > 8.2" >&2; exit 1
fi
# Pengaman: tidak boleh ada rahasia/lokal di paket; buang tes & dokumentasi vendor
rm -f "$STAGE/config/app_local.php" "$STAGE/config/.env"
find "$STAGE/vendor" -type d \( -name tests -o -name Tests -o -name test -o -name docs \) -prune -exec rm -rf {} +
BAD="$(find "$STAGE" \( -name 'app_local.php' -o -name '.env' -o -name '*.sqlite' \) ; find "$STAGE" -path "$STAGE/vendor" -prune -o \( -name '*.pem' -o -name '*.key' \) -print)"
if [ -n "$BAD" ]; then echo "$BAD" >&2; echo "GAGAL: berkas rahasia/lokal terdeteksi di paket" >&2; exit 1; fi
( cd "$STAGE" && zip -qr "$OUT" . -x '*.git*' )
echo "Paket: $OUT ($(du -h "$OUT" | cut -f1))"

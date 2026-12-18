#!/bin/bash
set -euo pipefail

APP_DIR="/home/u107214145/domains/789mahjongsociety.com/mahjong"
WEB_DIR="/home/u107214145/domains/789mahjongsociety.com/public_html"
BRANCH="main"

echo "   DEPLOY LARAVEL"
echo "======================================"

cd "$APP_DIR"

echo "==> Update dari Git"
git fetch origin
git reset --hard "origin/$BRANCH"

echo "==> Install dependency PHP"
composer install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction

# Hasil build Vite (public/build) sudah ikut tersimpan di Git.
# Build ulang di server hanya dilakukan jika diminta lewat BUILD_ON_SERVER=1.
# Jika build server gagal, file build dari Git dipulihkan agar public_html
# tidak pernah tertinggal dari manifest yang dibaca Laravel.
if [ "${BUILD_ON_SERVER:-0}" = "1" ]; then
    if command -v npm >/dev/null 2>&1; then
        echo "==> Build Vite di server"
        if npm ci && npm run build; then
            echo "==> Build Vite selesai"
        else
            echo "==> PERINGATAN: build Vite gagal, memakai public/build dari Git"
            git checkout -- public/build
        fi
    else
        echo "==> PERINGATAN: npm tidak tersedia, memakai public/build dari Git"
    fi
else
    echo "==> Memakai public/build yang sudah di-commit di Git"
    echo "    (jalankan dengan BUILD_ON_SERVER=1 untuk build ulang di server)"
fi

if [ ! -f "$APP_DIR/public/build/manifest.json" ]; then
    echo "==> ERROR: public/build/manifest.json tidak ditemukan"
    exit 1
fi

echo "==> Pastikan folder storage tersedia"
mkdir -p "$APP_DIR/storage/app/public"

echo "==> Hapus file hot Vite agar tidak memakai dev server"
rm -f "$APP_DIR/public/hot" "$WEB_DIR/hot"

echo "==> Set permission storage"
chmod -R 775 "$APP_DIR/storage"
chmod -R 775 "$APP_DIR/bootstrap/cache"

echo "==> Sync public ke public_html"
rsync -av --delete \
    --exclude='index.php' \
    --exclude='storage' \
    --exclude='hot' \
    "$APP_DIR/public/" "$WEB_DIR/"

echo "==> Membuat symbolic link storage"

# Hapus storage lama jika ada
if [ -L "$WEB_DIR/storage" ] || [ -e "$WEB_DIR/storage" ]; then
    rm -rf "$WEB_DIR/storage"
fi

# Buat symbolic link
ln -s "$APP_DIR/storage/app/public" "$WEB_DIR/storage"

echo "==> Cek symbolic link"
ls -lah "$WEB_DIR/storage"

echo "==> Membuat index.php custom"

cat > "$WEB_DIR/index.php" <<'PHP'
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

require __DIR__.'/../mahjong/vendor/autoload.php';

$app = require_once __DIR__.'/../mahjong/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
)->send();

$kernel->terminate($request, $response);
PHP

echo "==> Clear cache Laravel"
php artisan optimize:clear

echo "==> Cache konfigurasi, route, event, dan view Laravel"
php artisan optimize

echo "==> Deployment selesai"

echo "======================================"
echo "   DEPLOY BERHASIL"
echo "======================================"

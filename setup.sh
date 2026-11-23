#!/usr/bin/env bash
# إعداد AdScope Wall: ينشئ مشروع Laravel جديدًا ثم يطبّق عليه backend-overlay.
# المتطلبات: PHP 8.2+، Composer، Node 18+، MySQL يعمل.
set -euo pipefail
cd "$(dirname "$0")"

DB_NAME="${DB_NAME:-adscope}"

if [ ! -d backend ]; then
  composer create-project laravel/laravel backend --prefer-dist --no-interaction
fi

cd backend
php artisan install:api --no-interaction || true     # Sanctum + routes/api.php
cd ..

# انسخ طبقة AdScope فوق Laravel (تستبدل routes/api.php و bootstrap/app.php و User و AppServiceProvider)
cp -R backend-overlay/. backend/
rm -f backend/.env.additions

# اضبط .env: احذف المفاتيح القديمة (حتى المعلّقة) ثم أضف القيم الجديدة
ENVF=backend/.env
while IFS= read -r line; do
  [ -z "$line" ] && continue
  key="${line%%=*}"
  sed -i -E "/^#? ?${key}=/d" "$ENVF"
done < backend-overlay/.env.additions
{ echo; cat backend-overlay/.env.additions; } >> "$ENVF"
sed -i -E "s/^DB_DATABASE=.*/DB_DATABASE=${DB_NAME}/" "$ENVF"

echo ">> أنشئ قاعدة البيانات إن لم تكن موجودة: CREATE DATABASE ${DB_NAME} CHARACTER SET utf8mb4;"
echo ">> عدّل DB_USERNAME / DB_PASSWORD في backend/.env ثم:"
echo "     cd backend && php artisan migrate"
echo "     cd ../frontend && npm install"
echo ">> التشغيل: ./dev.sh"

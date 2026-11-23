#!/usr/bin/env bash
# تشغيل بيئة التطوير: الخادم + 3 عمّال طابور (البحث يتوازى بعدد العمّال) + Vite
set -euo pipefail
cd "$(dirname "$0")"

pids=()
cleanup() { kill "${pids[@]}" 2>/dev/null || true; }
trap cleanup EXIT INT TERM

( cd backend && php artisan serve --host=127.0.0.1 --port=8000 ) & pids+=($!)
for i in 1 2 3; do
  ( cd backend && php artisan queue:work --sleep=1 --tries=1 --timeout=1300 ) & pids+=($!)
done
( cd frontend && npm run dev ) & pids+=($!)

echo "الواجهة: http://localhost:5173   |   الـ API: http://127.0.0.1:8000"
wait

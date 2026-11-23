# ============================================
# adscope — nginx config for the VPS
# Domain: adscope.souqify.app
# Layout: /var/www/adscope/{backend,frontend}
# ============================================

# 1) Copy the config
sudo cp deploy/nginx/adscope.conf /etc/nginx/sites-available/adscope
sudo ln -sf /etc/nginx/sites-available/adscope /etc/nginx/sites-enabled/adscope
sudo rm -f /etc/nginx/sites-enabled/default

# 2) Build the frontend
cd /var/www/adscope/frontend
npm install
npm run build          # outputs to frontend/dist

# 3) Backend (Laravel) — run ONCE
cd /var/www/adscope/backend
composer install --no-dev --optimize-autoloader
cp .env.example .env   # (if no .env yet) then edit DB creds & APP_URL
php artisan key:generate
php artisan migrate --force
php artisan config:cache
php artisan route:cache
chown -R www-data:www-data storage bootstrap/cache

# 4) Run Laravel WITHOUT Octane/sail (plain php-fpm style):
#    Simplest reliable option = a systemd service on port 8000:
sudo tee /etc/systemd/system/adscope-api.service > /dev/null <<'EOF'
[Unit]
Description=AdScope Laravel API
After=network.target mysql.service

[Service]
User=www-data
Group=www-data
WorkingDirectory=/var/www/adscope/backend
ExecStart=/usr/bin/php artisan serve --host=127.0.0.1 --port=8000
Restart=always
RestartSec=3

[Install]
WantedBy=multi-user.target
EOF
sudo systemctl daemon-reload
sudo systemctl enable --now adscope-api

# 5) Test & reload nginx
sudo nginx -t
sudo systemctl reload nginx

# 6) HTTPS (certbot) — after DNS has propagated
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d adscope.souqify.app

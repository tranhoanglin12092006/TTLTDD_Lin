#!/usr/bin/env sh
set -e

# Ã„ÂÃ¡ÂºÂ£m bÃ¡ÂºÂ£o APP_KEY luÃƒÂ´n chuÃ¡ÂºÂ©n Ã„â€˜Ã¡Â»â€¹nh dÃ¡ÂºÂ¡ng base64 32-byte cho AES-256-CBC (trÃƒÂ¡nh lÃ¡Â»â€”i 500 trÃƒÂªn web routes)
case "${APP_KEY:-}" in
  base64:*) ;;
  *)
    export APP_KEY="base64:$(php -r "echo base64_encode(hash('sha256', getenv('APP_KEY') ?: 'milkyway-cafe-render-secret', true));")"
    ;;
esac

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
chmod -R 775 storage bootstrap/cache

# TÃ¡ÂºÂ¡o symlink storage nÃ¡ÂºÂ¿u chÃ†Â°a cÃƒÂ³
php artisan storage:link 2>/dev/null || true

# ChÃ¡ÂºÂ¡y migration database (TiDB Cloud / MySQL)
php artisan migrate --force

# NÃ¡ÂºÂ¿u bÃ¡ÂºÂ­t DB_SEED_ON_BOOT=true Ã¡Â»Å¸ lÃ¡ÂºÂ§n deploy Ã„â€˜Ã¡ÂºÂ§u tiÃƒÂªn thÃƒÂ¬ seed dÃ¡Â»Â¯ liÃ¡Â»â€¡u mÃ¡ÂºÂ«u
if [ "${DB_SEED_ON_BOOT:-false}" = "true" ]; then
  php artisan db:seed --force || true
fi

# GÃƒÂ¡n Ã¡ÂºÂ£nh mÃ¡ÂºÂ·c Ã„â€˜Ã¡Â»â€¹nh tÃ¡Â»Â« public/images/products cho cÃƒÂ¡c mÃƒÂ³n chÃ†Â°a cÃƒÂ³ Ã¡ÂºÂ£nh
php -r "
require 'vendor/autoload.php';
\$app = require 'bootstrap/app.php';
\$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach (App\Models\Product::whereNull('image')->orWhere('image', '')->get() as \$p) {
    \$n = mb_strtolower(\$p->name);
    if (str_contains(\$n, 'matcha') || str_contains(\$n, 'trÃƒÂ  xanh')) \$img = 'images/products/iced_matcha_latte.jpg';
    elseif (str_contains(\$n, 'dÃƒÂ¢u')) \$img = 'images/products/strawberry_milk_tea.jpg';
    elseif (str_contains(\$n, 'trÃƒÂ  sÃ¡Â»Â¯a') || str_contains(\$n, 'hÃ¡Â»â€œng trÃƒÂ ') || str_contains(\$n, 'ÃƒÂ´ long')) \$img = 'images/products/boba_milk_tea.jpg';
    elseif (str_contains(\$n, 'Ã„â€˜ÃƒÂ o') || str_contains(\$n, 'vÃ¡ÂºÂ£i') || str_contains(\$n, 'sen') || str_contains(\$n, 'mÃƒÂ£ng cÃ¡ÂºÂ§u') || str_contains(\$n, 'trÃƒÂ ')) \$img = 'images/products/peach_fruit_tea.jpg';
    elseif (str_contains(\$n, 'bÃƒÂ¡nh') || str_contains(\$n, 'croissant') || str_contains(\$n, 'tiramisu') || str_contains(\$n, 'mousse')) \$img = 'images/products/croissant_pastry.jpg';
    elseif (str_contains(\$n, 'macchiato') || str_contains(\$n, 'caramel')) \$img = 'images/products/caramel_macchiato.jpg';
    elseif (str_contains(\$n, 'Ã„â€˜en') || str_contains(\$n, 'americano')) \$img = 'images/products/iced_black_coffee.jpg';
    else \$img = 'images/products/iced_milk_coffee.jpg';
    \$p->update(['image' => \$img]);
}
" || true

php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

PORT_TO_USE="${PORT:-8000}"
export PHP_CLI_SERVER_WORKERS=4
echo "Starting MilkyWay Cafe Laravel server (4 workers) on 0.0.0.0:${PORT_TO_USE}"
exec php -S "0.0.0.0:${PORT_TO_USE}" -t public

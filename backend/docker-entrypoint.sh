#!/usr/bin/env sh
set -e

# Äáº£m báº£o APP_KEY luÃ´n chuáº©n Ä‘á»‹nh dáº¡ng base64 32-byte cho AES-256-CBC (trÃ¡nh lá»—i 500 trÃªn web routes)
case "${APP_KEY:-}" in
  base64:*) ;;
  *)
    export APP_KEY="base64:$(php -r "echo base64_encode(hash('sha256', getenv('APP_KEY') ?: 'milkyway-cafe-render-secret', true));")"
    ;;
esac

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Táº¡o symlink storage náº¿u chÆ°a cÃ³
php artisan storage:link 2>/dev/null || true

# Cháº¡y migration database (TiDB Cloud / MySQL)
php artisan migrate --force

# Náº¿u báº­t DB_SEED_ON_BOOT=true á»Ÿ láº§n deploy Ä‘áº§u tiÃªn thÃ¬ seed dá»¯ liá»‡u máº«u
if [ "${DB_SEED_ON_BOOT:-false}" = "true" ]; then
  php artisan db:seed --force || true
fi

# GÃ¡n áº£nh máº·c Ä‘á»‹nh tá»« public/images/products cho cÃ¡c mÃ³n chÆ°a cÃ³ áº£nh
php -r "
require 'vendor/autoload.php';
\$app = require 'bootstrap/app.php';
\$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach (App\Models\Product::whereNull('image')->orWhere('image', '')->get() as \$p) {
    \$n = mb_strtolower(\$p->name);
    if (str_contains(\$n, 'matcha') || str_contains(\$n, 'trÃ  xanh')) \$img = 'images/products/iced_matcha_latte.jpg';
    elseif (str_contains(\$n, 'dÃ¢u')) \$img = 'images/products/strawberry_milk_tea.jpg';
    elseif (str_contains(\$n, 'trÃ  sá»¯a') || str_contains(\$n, 'há»“ng trÃ ') || str_contains(\$n, 'Ã´ long')) \$img = 'images/products/boba_milk_tea.jpg';
    elseif (str_contains(\$n, 'Ä‘Ã o') || str_contains(\$n, 'váº£i') || str_contains(\$n, 'sen') || str_contains(\$n, 'mÃ£ng cáº§u') || str_contains(\$n, 'trÃ ')) \$img = 'images/products/peach_fruit_tea.jpg';
    elseif (str_contains(\$n, 'bÃ¡nh') || str_contains(\$n, 'croissant') || str_contains(\$n, 'tiramisu') || str_contains(\$n, 'mousse')) \$img = 'images/products/croissant_pastry.jpg';
    elseif (str_contains(\$n, 'macchiato') || str_contains(\$n, 'caramel')) \$img = 'images/products/caramel_macchiato.jpg';
    elseif (str_contains(\$n, 'Ä‘en') || str_contains(\$n, 'americano')) \$img = 'images/products/iced_black_coffee.jpg';
    else \$img = 'images/products/iced_milk_coffee.jpg';
    \$p->update(['image' => \$img]);
}
" || true

php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

PORT_TO_USE="${PORT:-8000}"
echo "Starting MilkyWay Cafe Laravel server on 0.0.0.0:${PORT_TO_USE}"
exec php -S "0.0.0.0:${PORT_TO_USE}" -t public

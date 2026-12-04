#!/usr/bin/env bash
# Магазин одежды (Ruslan Store): установка на Linux/macOS (нужен PHP 8.3+)
# Laravel с библиотеками берётся из папки "laravel" репозитория; если её нет - через Composer.
set -euo pipefail

# Работаем в папке скрипта, откуда бы его ни запустили
cd "$(dirname "$0")"

command -v php >/dev/null || { echo "PHP не найден"; exit 1; }
for d in app config database lang public resources routes tests; do [ -d "$d" ] || { echo "Не найдена папка $d рядом со скриптом"; exit 1; }; done
[ -e shop ] && { echo 'Папка "shop" уже существует'; exit 1; }

php -v
if [ -f laravel/vendor/autoload.php ]; then
    echo "Копирую Laravel с библиотеками из репозитория..."
    cp -R laravel shop
    cp shop/.env.example shop/.env
    touch shop/database/database.sqlite
    (cd shop && php artisan key:generate --force)
else
    command -v composer >/dev/null || { echo "Composer не найден"; exit 1; }
    composer create-project laravel/laravel shop
fi
for d in app config database lang public resources routes tests; do cp -R "$d/." "shop/$d/"; done

sed -i.bak -E 's/^APP_LOCALE=.*/APP_LOCALE=uk/; s/^APP_FALLBACK_LOCALE=.*/APP_FALLBACK_LOCALE=uk/; s/^APP_NAME=.*/APP_NAME=RuslanStore/; s#^APP_URL=.*#APP_URL=http://127.0.0.1:8001#' shop/.env
rm -f shop/.env.bak

cd shop
php artisan package:discover >/dev/null
php artisan migrate --seed --force
php artisan storage:link

echo
echo "Готово. Запуск: cd shop && php artisan serve --port=8001  ->  http://127.0.0.1:8001"
echo "Админка: /admin   admin@shop.local / admin12345 (СМЕНИТЕ ПАРОЛЬ!)"

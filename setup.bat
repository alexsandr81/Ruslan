@echo off
chcp 65001 >nul
REM ============================================================
REM  Магазин одежды (Ruslan Store): установка на Windows (нужен PHP 8.3+)
REM  Сайт создаётся в папке "shop" РЯДОМ с этим файлом.
REM  Laravel со всеми библиотеками лежит в репозитории (папка "laravel"),
REM  поэтому Composer и интернет не нужны. Если папки "laravel" нет -
REM  Laravel скачивается через Composer, как раньше.
REM ============================================================

REM Работаем в папке, где лежит сам скрипт (а не там, откуда его запустили)
cd /d "%~dp0"

where php >nul 2>nul || (echo PHP не найден. Запускайте из терминала Laragon, см. README.md & pause & exit /b 1)

if exist shop (echo Папка "shop" уже существует. Удалите её: rmdir /s /q shop & pause & exit /b 1)

REM Проверяем, что файлы магазина на месте
for %%D in (app config database lang public resources routes tests) do (
    if not exist "%%D" (echo Не найдена папка "%%D" рядом со скриптом. Распакуйте проект целиком. & pause & exit /b 1)
)

echo [0/5] Проверяю PHP. Если на этой строке всё зависло - проблема в самом PHP, см. README, раздел 9.
php -v || (echo PHP не запускается & pause & exit /b 1)

if exist "laravel\vendor\autoload.php" goto bundled

echo [1/5] Папки laravel нет - скачиваю чистый Laravel через Composer...
where composer >nul 2>nul || (echo Composer не найден. Установите Laragon, см. README.md & pause & exit /b 1)
call composer create-project laravel/laravel shop || (echo Ошибка установки Laravel & pause & exit /b 1)
goto overlay

:bundled
echo [1/5] Копирую Laravel с библиотеками из репозитория, без интернета...
xcopy /E /I /Q /H /Y laravel shop >nul || (echo Ошибка копирования Laravel & pause & exit /b 1)
copy /Y shop\.env.example shop\.env >nul
type nul > shop\database\database.sqlite
pushd shop
call php artisan key:generate --force || (echo Ошибка: не удалось создать ключ приложения & popd & pause & exit /b 1)
popd

:overlay
echo [2/5] Копирую файлы магазина...
for %%D in (app config database lang public resources routes tests) do (
    xcopy /E /Y /I /Q "%%D" "shop\%%D" >nul || (echo Ошибка копирования %%D & pause & exit /b 1)
)

echo [3/5] Настраиваю язык (украинский по умолчанию), название и адрес...
powershell -NoProfile -Command "$f = (Resolve-Path 'shop\.env').Path; $t = (Get-Content $f) -replace '^APP_LOCALE=.*','APP_LOCALE=uk' -replace '^APP_FALLBACK_LOCALE=.*','APP_FALLBACK_LOCALE=uk' -replace '^APP_NAME=.*','APP_NAME=RuslanStore' -replace '^APP_URL=.*','APP_URL=http://127.0.0.1:8001'; [IO.File]::WriteAllLines($f, $t, (New-Object Text.UTF8Encoding $false))" || (echo Ошибка настройки .env & pause & exit /b 1)

cd shop
echo [4/5] Создаю базу данных и демо-товары...
call php artisan package:discover >nul
call php artisan migrate --seed --force || (echo Ошибка миграции & pause & exit /b 1)
call php artisan storage:link

echo [5/5] Готово!
echo.
echo   Запуск:   cd "%~dp0shop"  ^&^&  php artisan serve --port=8001
echo   Сайт:     http://127.0.0.1:8001
echo   Админка:  http://127.0.0.1:8001/admin
echo   Вход:     admin@shop.local / admin12345   (СМЕНИТЕ ПАРОЛЬ!)
echo.
pause

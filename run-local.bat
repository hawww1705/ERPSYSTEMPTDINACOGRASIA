@echo off
title PT Dinaco Grasia ERP - Local Server
set PATH=C:\laragon\bin\php\php-8.3.33;%PATH%
cd /d C:\WORK\dinaco-grasia-erp
echo Menjalankan PT Dinaco Grasia ERP di http://127.0.0.1:8010 ...
start "" http://127.0.0.1:8010/login
php artisan serve --host=127.0.0.1 --port=8010
pause

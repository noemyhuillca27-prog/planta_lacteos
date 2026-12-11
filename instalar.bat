@echo off
REM Enciende el sistema. Crea o actualiza la base de datos SIN borrar tus datos.
php artisan sistema:preparar
start http://127.0.0.1:8000
php artisan serve

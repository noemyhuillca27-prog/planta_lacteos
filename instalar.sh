#!/usr/bin/env sh
# Enciende el sistema. Crea o actualiza la base de datos SIN borrar tus datos.
php artisan sistema:preparar
php artisan serve

<?php

/**
 * Revisa por qué el sistema podría fallar y dice cómo arreglarlo.
 * Uso (desde la carpeta del proyecto):   php diagnostico.php
 */
$raiz = __DIR__;
$fallos = 0;
$ok = function (string $t) { echo "  [ OK ] $t\n"; };
$mal = function (string $t, string $arreglo) use (&$fallos) { $fallos++; echo "  [FALLA] $t\n          -> $arreglo\n"; };

echo "\nDIAGNÓSTICO · Perlas\n===============================\n";

// 1. PHP
PHP_VERSION_ID >= 80200 ? $ok('PHP ' . PHP_VERSION) : $mal('PHP ' . PHP_VERSION . ' es muy antiguo (se necesita 8.2 o más)', 'Actualiza XAMPP/PHP a la versión 8.2 o superior.');

// 2. Extensiones (SQLite solo hace falta si la base de datos es SQLite)
$conexionEnv = is_file("$raiz/.env") && preg_match('/^\s*DB_CONNECTION=(\w+)/m', (string) file_get_contents("$raiz/.env"), $mc) ? $mc[1] : 'sqlite';
foreach (['pdo_sqlite' => 'activa extension=pdo_sqlite en php.ini', 'sqlite3' => 'activa extension=sqlite3 en php.ini', 'mbstring' => 'activa extension=mbstring en php.ini',
          'openssl' => 'activa extension=openssl en php.ini', 'tokenizer' => 'activa la extensión tokenizer', 'xml' => 'activa extension=xml/dom', 'ctype' => 'activa ctype',
          'fileinfo' => 'activa extension=fileinfo en php.ini'] as $ext => $como) {
    if ($conexionEnv === 'mysql' && in_array($ext, ['pdo_sqlite', 'sqlite3'], true)) { continue; }
    extension_loaded($ext) ? $ok("Extensión $ext") : $mal("Falta la extensión $ext", "$como (quita el ; del inicio de la línea y reinicia).");
}
echo "          (php.ini en uso: " . (php_ini_loaded_file() ?: 'ninguno') . ")\n";

// 3. Carpeta vendor
is_file("$raiz/vendor/autoload.php") ? $ok('Carpeta vendor (librerías)') : $mal('Falta la carpeta vendor', 'Ejecuta: composer install');

// 4. .env y clave
$env = is_file("$raiz/.env") ? file_get_contents("$raiz/.env") : '';
$env !== '' ? $ok('Archivo .env') : $mal('Falta el archivo .env', 'No hace falta hacer nada: se crea solo al abrir el sistema. O copia .env.example como .env.');
if ($env !== '') {
    preg_match('/^APP_KEY=base64:\S+/m', $env) ? $ok('Clave APP_KEY') : $mal('APP_KEY vacía', 'Ejecuta: php artisan key:generate');
    preg_match('/^APP_DEBUG=true/mi', $env) ? $ok('APP_DEBUG=true (los errores se verán en pantalla)') : print("  [ AVISO ] APP_DEBUG no es true: el navegador solo mostrará \"Server Error\". Ponlo en true para ver el detalle.\n");
}

// 5. Base de datos (la revisa el propio sistema: sirve para SQLite y para MySQL)
$conexion = preg_match('/^\s*DB_CONNECTION=(\w+)/m', $env, $m) ? $m[1] : 'sqlite';
if ($conexion === 'mysql' && ! extension_loaded('pdo_mysql')) {
    $mal('Falta la extensión pdo_mysql', 'Activa extension=pdo_mysql en php.ini (quita el ; del inicio de la línea) y reinicia.');
}
if (is_file("$raiz/vendor/autoload.php") && $env !== '' && PHP_VERSION_ID >= 80200) {
    $salida = []; $codigo = 0;
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$raiz/artisan") . ' sistema:estado 2>&1', $salida, $codigo);
    echo implode("\n", array_map(fn ($l) => rtrim($l), $salida)) . "\n";
    if ($codigo !== 0) { $fallos++; }
}

// 6. Permisos de escritura
foreach (['storage', 'storage/logs', 'storage/framework/views', 'storage/framework/cache', 'storage/framework/sessions', 'bootstrap/cache', 'database'] as $d) {
    if (! is_dir("$raiz/$d")) { @mkdir("$raiz/$d", 0775, true); }
    is_dir("$raiz/$d") && is_writable("$raiz/$d") ? $ok("Se puede escribir en $d") : $mal("No se puede escribir en $d", 'Da permisos de escritura a esa carpeta (o créala si no existe).');
}

// 7. Último error registrado por el sistema
$log = "$raiz/storage/logs/laravel.log";
if (is_file($log)) {
    $lineas = preg_grep('/^\[\d{4}-\d\d-\d\d .*\]\s+\S+\.ERROR:/', file($log, FILE_IGNORE_NEW_LINES));
    if ($lineas) {
        echo "\n  Último error registrado:\n    " . substr(end($lineas), 0, 400) . "\n";
    }
}

echo "\n" . ($fallos ? "Se encontraron $fallos problema(s). Corrígelos y vuelve a ejecutar: php diagnostico.php\n" : "Todo en orden. Enciende el sistema con: php artisan serve\n") . "\n";
exit($fallos ? 1 : 0);

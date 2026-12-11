<?php

/**
 * Arranque seguro: si falta el archivo .env (por ejemplo, al descomprimir o copiar la carpeta
 * algunos programas omiten los archivos que empiezan con punto) lo crea con valores locales
 * y una clave nueva, para que el sistema no falle con "500 Server Error".
 */
(function () {
    $ruta = dirname(__DIR__) . '/.env';
    $contenido = is_file($ruta) ? (string) file_get_contents($ruta) : '';

    if ($contenido === '') {
        $ejemplo = dirname(__DIR__) . '/.env.example';
        $contenido = is_file($ejemplo) ? (string) file_get_contents($ejemplo) : implode("\n", [
            'APP_NAME="Perlas"', 'APP_ENV=local', 'APP_KEY=', 'APP_DEBUG=true', 'APP_URL=http://localhost',
            'APP_LOCALE=es', 'APP_FALLBACK_LOCALE=es', 'LOG_CHANNEL=stack', 'LOG_STACK=single', 'LOG_LEVEL=debug',
            'DB_CONNECTION=sqlite', 'SESSION_DRIVER=database', 'SESSION_LIFETIME=120', 'QUEUE_CONNECTION=sync',
            'CACHE_STORE=file', 'SEED_DEMO=true', '',
        ]);
    }

    if (! preg_match('/^APP_KEY=base64:\S+/m', $contenido)) {
        $clave = 'APP_KEY=base64:' . base64_encode(random_bytes(32));
        $contenido = preg_match('/^APP_KEY=.*$/m', $contenido)
            ? preg_replace('/^APP_KEY=.*$/m', $clave, $contenido, 1)
            : $clave . "\n" . $contenido;
    }

    if ($contenido !== (is_file($ruta) ? file_get_contents($ruta) : null)) {
        @file_put_contents($ruta, $contenido);
    }
})();

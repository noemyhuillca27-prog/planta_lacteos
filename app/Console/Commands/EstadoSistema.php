<?php

namespace App\Console\Commands;

use App\Models\Proveedor;
use App\Models\RecepcionLeche;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Informe de la base de datos para el diagnóstico (lo usa `php diagnostico.php`). */
class EstadoSistema extends Command
{
    protected $signature = 'sistema:estado';
    protected $description = 'Revisa la conexión a la base de datos y si faltan migraciones';

    public function handle(): int
    {
        $conexion = config('database.default');
        $bd = config("database.connections.$conexion.database");
        $problemas = 0;

        try {
            DB::connection()->getPdo();
            $this->line("  [ OK ] Conexión a la base de datos ($conexion: $bd)");
        } catch (\Throwable $e) {
            $this->line("  [FALLA] No se pudo conectar a la base de datos ($conexion: $bd)");
            $this->line('          -> ' . mb_substr(strtok($e->getMessage(), "\n"), 0, 220));
            $this->line($conexion === 'mysql'
                ? '          -> Enciende MySQL en XAMPP y revisa DB_DATABASE, DB_USERNAME y DB_PASSWORD en .env (la base debe existir).'
                : '          -> Ejecuta: php artisan sistema:preparar');

            return self::FAILURE;
        }

        $migrator = app('migrator');
        $archivos = array_keys($migrator->getMigrationFiles(database_path('migrations')));
        $hechas = Schema::hasTable('migrations') ? $migrator->getRepository()->getRan() : [];
        $pendientes = array_diff($archivos, $hechas);

        if ($pendientes) {
            $problemas++;
            $this->line('  [FALLA] La base de datos no está al día (faltan ' . count($pendientes) . ' migración/es)');
            $this->line('          -> Ejecuta: php artisan sistema:preparar   (no borra tus datos)');
        } else {
            $this->line('  [ OK ] Base de datos al día');
            $this->line('          (' . Proveedor::count() . ' proveedores, ' . RecepcionLeche::count() . ' recepciones registradas)');
        }

        return $problemas ? self::FAILURE : self::SUCCESS;
    }
}

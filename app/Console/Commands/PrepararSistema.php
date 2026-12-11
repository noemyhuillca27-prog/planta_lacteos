<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Deja la base de datos lista sin borrar nada: crea el archivo SQLite si falta, aplica las migraciones
 * pendientes y carga los datos iniciales solo si todavía no hay usuarios.
 */
class PrepararSistema extends Command
{
    protected $signature = 'sistema:preparar';
    protected $description = 'Crea o actualiza la base de datos sin borrar datos y carga los datos iniciales si está vacía';

    public function handle(): int
    {
        if (config('database.default') === 'sqlite') {
            $ruta = config('database.connections.sqlite.database');
            if ($ruta && $ruta !== ':memory:' && ! file_exists($ruta)) {
                touch($ruta);
                $this->info("Se creó la base de datos: {$ruta}");
            }
        }

        $this->call('migrate', ['--force' => true]);

        if (! Schema::hasTable('users') || User::count() === 0) {
            $this->call('db:seed', ['--force' => true]);
            $this->info('Datos iniciales cargados.');
        }

        return self::SUCCESS;
    }
}

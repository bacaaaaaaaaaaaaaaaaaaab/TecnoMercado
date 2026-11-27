<?php

namespace App\Console\Commands;

use App\Services\ReactivacionPublicacionService;
use Illuminate\Console\Command;

class ReactivarPublicacionesPausadas extends Command
{
    protected $signature = 'publicaciones:reactivar-pausadas';

    protected $description = 'Reactivar publicaciones cuyo periodo de pausa terminó';

    public function handle(
        ReactivacionPublicacionService $servicio
    ): int {
        $cantidad = $servicio->reactivarPublicacionesVencidas();

        $this->info(
            "Publicaciones reactivadas: {$cantidad}"
        );

        return self::SUCCESS;
    }
}

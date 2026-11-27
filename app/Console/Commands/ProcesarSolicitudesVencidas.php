<?php

namespace App\Console\Commands;

use App\Services\VencimientoPedidoService;
use Illuminate\Console\Command;

class ProcesarSolicitudesVencidas extends Command
{
    protected $signature = 'pedidos:procesar-vencidos';

    protected $description = 'Procesar automáticamente las solicitudes de vendedor vencidas';

    public function handle(
        VencimientoPedidoService $servicio
    ): int {
        $cantidad = $servicio->procesarSolicitudesVencidas();

        $this->info(
            "Solicitudes vencidas procesadas: {$cantidad}"
        );

        return self::SUCCESS;
    }
}

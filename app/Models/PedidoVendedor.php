<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PedidoVendedor extends Model
{
    protected $table = 'pedidos_vendedor';

    protected $primaryKey = 'id_pedido_vendedor';

    protected $fillable = [
        'id_pedido',
        'id_vendedor',
        'subtotal_referencia',
        'punto_entrega',
        'estado',
        'fecha_respuesta',
        'fecha_limite_respuesta',
        'codigo_entrega',
        'fecha_entrega',
        'id_usuario_confirma_entrega',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_referencia' => 'decimal:2',
            'fecha_respuesta' => 'datetime',
            'fecha_limite_respuesta' => 'datetime',
            'codigo_entrega' => 'encrypted',
            'fecha_entrega' => 'datetime',
        ];
    }

    /**
     * Pedido general al que pertenece esta solicitud.
     */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(
            Pedido::class,
            'id_pedido',
            'id_pedido'
        );
    }

    /**
     * Vendedor que recibe esta solicitud.
     */
    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(
            Vendedor::class,
            'id_vendedor',
            'id_vendedor'
        );
    }

    /**
     * Detalles de productos incluidos en esta solicitud.
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(
            DetallePedido::class,
            'id_pedido_vendedor',
            'id_pedido_vendedor'
        );
    }

    /**
     * Historial de cambios de estado de esta solicitud.
     */
    public function historialEstados(): HasMany
    {
        return $this->hasMany(
            HistorialEstadoPedido::class,
            'id_pedido_vendedor',
            'id_pedido_vendedor'
        );
    }

    /**
     * Notificaciones relacionadas con esta solicitud.
     */
    public function notificaciones(): HasMany
    {
        return $this->hasMany(
            Notificacion::class,
            'id_pedido_vendedor',
            'id_pedido_vendedor'
        );
    }

    public function usuarioConfirmaEntrega()
    {
        return $this->belongsTo(
            Usuario::class,
            'id_usuario_confirma_entrega',
            'id_usuario'
        );
    }

}

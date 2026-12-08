<div>
    <header>
        <nav class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-7 gap-y-3 px-4 py-4 text-sm font-semibold sm:px-6 lg:px-8">

                <a href="{{ route('home') }}"
                   class="text-slate-600 hover:text-black">
                    Inicio
                </a>

                <a href="{{ url('/carrito') }}"
                   class="text-slate-600 hover:text-black">
                    Carrito
                </a>

                <a href="{{ url('/notificaciones') }}"
                   class="text-slate-600 hover:text-black">
                    Notificaciones
                </a>

                <a href="{{ route('cuenta.favoritos') }}"
                   class="border-b-2 border-black pb-1 text-black">
                    Favoritos
                </a>

                <a href="{{ url('/mis-pedidos') }}"
                   class="text-slate-600 hover:text-black">
                    Mis pedidos
                </a>

            </div>
        </nav>
        <a href="{{ route('vendedor.perfil') }}">Volver al panel del vendedor</a>
        <h1>Solicitudes recibidas</h1>
        <p>Revisa los productos solicitados y registra tu respuesta para cada uno.</p>
    </header>

    @if (session()->has('mensaje_exito'))
        <p role="status">{{ session('mensaje_exito') }}</p>
    @endif

    @if (session()->has('mensaje_error'))
        <p role="alert">{{ session('mensaje_error') }}</p>
    @endif

    <main>
        @forelse ($solicitudes as $solicitud)
            <section>
                <article>
                    <h2>Solicitud #{{ $solicitud->id_pedido_vendedor }}</h2>

                    <p>
                        Pedido general:
                        #{{ $solicitud->id_pedido }}
                    </p>

                    <p>
                        Comprador:
                        {{ $solicitud->pedido->comprador->correo ?? 'Comprador no disponible' }}
                    </p>

                    <p>
                        Recibida:
                        {{ $solicitud->created_at?->format('d/m/Y H:i') ?? 'Fecha no disponible' }}
                    </p>

                    <p>
                        Estado:
                        {{ ucfirst(str_replace('_', ' ', $solicitud->estado)) }}
                    </p>

                    @if ($solicitud->fecha_limite_respuesta)
                        <p>
                            Fecha límite:
                            {{ $solicitud->fecha_limite_respuesta->format('d/m/Y H:i') }}
                        </p>
                    @endif
                </article>

                @foreach ($solicitud->detalles as $detalle)
                    <article>
                        <h3>{{ $detalle->nombre_producto }}</h3>

                        <p>
                            Cantidad solicitada:
                            {{ $detalle->cantidad }}
                        </p>

                        <p>
                            Precio unitario de referencia:
                            ${{ number_format((float) $detalle->precio_unitario_referencia, 2) }}
                        </p>

                        <p>
                            Estado de respuesta:
                            {{ ucfirst($detalle->estado_respuesta ?? 'pendiente') }}
                        </p>

                        @if ($detalle->estado_respuesta === 'pendiente')
                            @php
                                $idDetalle = $detalle->id_detalle_pedido;

                                $respuesta = $respuestas[$idDetalle] ?? [
                                    'estado_respuesta' => 'aceptado',
                                    'disponibilidad_producto' => '1',
                                    'motivo_respuesta' => '',
                                    'accion_publicacion' => '',
                                    'justificacion_publicacion' => '',
                                ];

                                $vencida = $solicitud->fecha_limite_respuesta
                                    && $solicitud->fecha_limite_respuesta->isPast();
                            @endphp

                            @if ($vencida)
                                <p>El plazo para responder esta solicitud ha vencido.</p>
                            @else
                                <div>
                                    <label for="disponibilidad-{{ $idDetalle }}">
                                        ¿El producto está disponible?
                                    </label>

                                    <select
                                        id="disponibilidad-{{ $idDetalle }}"
                                        wire:model.live="respuestas.{{ $idDetalle }}.disponibilidad_producto"
                                    >
                                        <option value="1">Sí, está disponible</option>
                                        <option value="0">No está disponible</option>
                                    </select>

                                    @error("respuestas.$idDetalle.disponibilidad_producto")
                                        <p role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="decision-{{ $idDetalle }}">
                                        Respuesta al comprador
                                    </label>

                                    <select
                                        id="decision-{{ $idDetalle }}"
                                        wire:model="respuestas.{{ $idDetalle }}.estado_respuesta"
                                    >
                                        <option value="aceptado">Aceptar producto</option>
                                        <option value="rechazado">Rechazar producto</option>
                                    </select>

                                    @error("respuestas.$idDetalle.estado_respuesta")
                                        <p role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                @if (
                                    ($respuesta['estado_respuesta'] ?? 'aceptado') === 'rechazado'
                                    || ($respuesta['disponibilidad_producto'] ?? '1') === '0'
                                )
                                    <div>
                                        <label for="motivo-{{ $idDetalle }}">
                                            Motivo del rechazo
                                        </label>

                                        <textarea
                                            id="motivo-{{ $idDetalle }}"
                                            wire:model="respuestas.{{ $idDetalle }}.motivo_respuesta"
                                            rows="3"
                                        ></textarea>

                                        @error("respuestas.$idDetalle.motivo_respuesta")
                                            <p role="alert">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endif

                                @if (($respuesta['disponibilidad_producto'] ?? '1') === '0')
                                    <div>
                                        <label for="accion-{{ $idDetalle }}">
                                            ¿Qué deseas hacer con la publicación?
                                        </label>

                                        <select
                                            id="accion-{{ $idDetalle }}"
                                            wire:model="respuestas.{{ $idDetalle }}.accion_publicacion"
                                        >
                                            <option value="">Selecciona una opción</option>
                                            <option value="mantener">Mantener publicada</option>
                                            <option value="pausar">Pausar durante siete días</option>
                                            <option value="retirar">Retirar de la tienda</option>
                                        </select>

                                        @error("respuestas.$idDetalle.accion_publicacion")
                                            <p role="alert">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    @if (($respuesta['accion_publicacion'] ?? '') === 'mantener')
                                        <div>
                                            <label for="justificacion-{{ $idDetalle }}">
                                                Justificación para mantener la publicación
                                            </label>

                                            <textarea
                                                id="justificacion-{{ $idDetalle }}"
                                                wire:model="respuestas.{{ $idDetalle }}.justificacion_publicacion"
                                                rows="3"
                                            ></textarea>

                                            @error("respuestas.$idDetalle.justificacion_publicacion")
                                                <p role="alert">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    @endif
                                @endif

                                @error("respuestas.$idDetalle.inventario")
                                    <p role="alert">{{ $message }}</p>
                                @enderror

                                <button
                                    type="button"
                                    wire:click="responder({{ $idDetalle }})"
                                    wire:loading.attr="disabled"
                                    wire:target="responder({{ $idDetalle }})"
                                >
                                    <span wire:loading.remove wire:target="responder({{ $idDetalle }})">
                                        Registrar respuesta
                                    </span>
                                    <span wire:loading wire:target="responder({{ $idDetalle }})">
                                        Procesando...
                                    </span>
                                </button>
                            @endif
                        @else
                            <p>
                                Respuesta registrada:
                                {{ ucfirst($detalle->estado_respuesta) }}
                            </p>

                            @if ($detalle->motivo_respuesta)
                                <p>Motivo: {{ $detalle->motivo_respuesta }}</p>
                            @endif
                        @endif
                    </article>
                @endforeach
            </section>
        @empty
            <section>
                <h2>No tienes solicitudes pendientes</h2>
                <p>Cuando un comprador solicite tus productos, aparecerán aquí.</p>
            </section>
        @endforelse
    </main>
</div>

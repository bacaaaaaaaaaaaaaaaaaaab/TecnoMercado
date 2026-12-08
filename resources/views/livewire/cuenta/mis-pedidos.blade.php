<div class="min-h-screen bg-slate-50 text-black">

    {{-- Encabezado principal --}}
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">

            <a href="{{ route('home') }}"
               class="text-3xl font-black tracking-tight text-black">
                //KUBI\\
            </a>

            <div class="w-full max-w-xl">
                <form action="{{ route('home') }}" method="GET" class="flex items-center rounded-xl border border-slate-300 bg-slate-50 px-4 py-3">
                    <svg class="h-5 w-5 shrink-0 text-black"
                         style="width: 20px; height: 20px;"
                         fill="none"
                         stroke="currentColor"
                         viewBox="0 0 24 24">
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              stroke-width="2"
                              d="m21 21-4.35-4.35m1.35-5.15a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/>
                    </svg>

                    <input type="text"
                           name="busqueda"
                           value="{{ request('busqueda') }}"
                           placeholder="Buscar productos..."
                           class="ml-3 w-full border-0 bg-transparent text-sm text-black placeholder-black outline-none focus:ring-0">
                </form>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ auth()->check() ? route('cuenta.perfil') : route('login') }}"
                   class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-black transition hover:bg-slate-100">
                    {{ auth()->check() ? 'Mi cuenta' : 'Iniciar sesión' }}
                </a>
            </div>

        </div>
    </header>

    {{-- Navegación --}}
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

    {{-- CONTENIDO DE MIS PEDIDOS --}}
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

        {{-- Encabezado --}}
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-black">
                    Mis pedidos
                </h1>

                <p class="mt-1.5 text-sm text-black">
                    Consulta tus solicitudes, revisa las respuestas de los vendedores
                    y conoce el estado de cada producto.
                </p>
            </div>

            <a
                href="{{ route('home') }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border-2 border-black bg-white px-4 py-2.5 text-sm font-bold text-black transition hover:bg-slate-100"
            >
                ← Volver a la tienda
            </a>
        </div>

        @if ($pedidos->isEmpty())

            {{-- Estado vacío --}}
            <section class="rounded-2xl border-2 border-black bg-white px-6 py-14 text-center">

                <h2 class="text-xl font-extrabold text-black">
                    Todavía no tienes pedidos
                </h2>

                <p class="mx-auto mt-2 max-w-md text-sm text-black">
                    Cuando solicites productos desde tu carrito, aparecerán aquí.
                </p>

                <a
                    href="{{ route('carrito.index') }}"
                    class="mt-6 inline-flex items-center justify-center rounded-xl border-2 border-black bg-white px-6 py-3 text-sm font-bold text-black transition hover:bg-slate-100"
                >
                    Ir a mi carrito
                </a>

            </section>

        @else

            {{-- Diseño de 2 columnas estilo maestro-detalle --}}
            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">

                {{-- COLUMNA IZQUIERDA: Lista compacta de pedidos --}}
                <aside class="space-y-4 lg:col-span-5">

                    @foreach ($pedidos as $pedido)
                        @php
                            $esActivo = $pedidoSeleccionadoId === $pedido->id_pedido;
                        @endphp

                        <article class="rounded-2xl bg-white p-5 transition {{ $esActivo ? 'border-2 border-black shadow-sm' : 'border border-black' }}">

                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-extrabold text-black">
                                        Pedido #{{ $pedido->id_pedido }}
                                    </h2>

                                    <p class="mt-1 text-xs font-medium text-black">
                                        {{ $pedido->fecha_solicitud?->format('d/m/Y H:i') ?? 'Fecha no disponible' }}
                                    </p>
                                </div>

                                <span class="shrink-0 rounded-full border border-black bg-white px-3 py-1 text-xs font-bold text-black">
                                    {{ $pedido->pedidos_vendedor_count }} {{ $pedido->pedidos_vendedor_count === 1 ? 'solicitud' : 'solicitudes' }}
                                </span>
                            </div>

                            <div class="mt-4 flex items-center justify-between gap-3 border-t border-black pt-3.5">
                                <div>
                                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-black">
                                        Total de referencia
                                    </span>
                                    <p class="text-base font-extrabold text-black">
                                        ${{ number_format((float) $pedido->total_referencia, 2) }} MXN
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    wire:click="verPedido({{ $pedido->id_pedido }})"
                                    wire:loading.attr="disabled"
                                    wire:target="verPedido"
                                    class="rounded-xl border-2 border-black bg-white px-4 py-2 text-xs font-bold text-black transition hover:bg-slate-100 disabled:opacity-50"
                                >
                                    <span wire:loading.remove wire:target="verPedido">
                                        Ver info
                                    </span>

                                    <span wire:loading wire:target="verPedido">
                                        Cargando...
                                    </span>
                                </button>
                            </div>

                        </article>
                    @endforeach

                    {{-- Paginación --}}
                    <div class="pt-4">
                        {{ $pedidos->links() }}
                    </div>

                </aside>

                {{-- COLUMNA DERECHA: Detalle completo del pedido seleccionado --}}
                @if ($pedidoActivo)
                    <section class="overflow-hidden rounded-2xl border-2 border-black bg-white lg:col-span-7">

                        {{-- Cabecera del detalle --}}
                        <div class="border-b-2 border-black p-5 sm:p-6">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">

                                <div>
                                    <span class="block text-xs font-bold uppercase tracking-wider text-black">
                                        Detalle del pedido
                                    </span>

                                    <h2 class="mt-1 text-2xl font-extrabold text-black">
                                        Pedido #{{ $pedidoActivo->id_pedido }}
                                    </h2>

                                    <p class="mt-1 text-sm text-black">
                                        <span class="font-semibold">Fecha de solicitud:</span>
                                        {{ $pedidoActivo->fecha_solicitud?->format('d/m/Y H:i') ?? 'No disponible' }}
                                    </p>
                                </div>

                                <div class="sm:text-right">
                                    <span class="block text-xs font-semibold uppercase tracking-wider text-black">
                                        Total de referencia
                                    </span>

                                    <p class="mt-1 text-2xl font-extrabold text-black">
                                        ${{ number_format((float) $pedidoActivo->total_referencia, 2) }} MXN
                                    </p>
                                </div>

                            </div>
                        </div>

                        {{-- Solicitudes por vendedor del pedido activo --}}
                        <div class="space-y-6 p-5 sm:p-6">

                            @foreach ($pedidoActivo->pedidosVendedor as $solicitud)

                                @php
                                    $estados = [
                                        'pendiente' => 'Pendiente',
                                        'en_proceso' => 'En proceso',
                                        'aceptado' => 'Aceptada',
                                        'rechazado' => 'Rechazada',
                                        'parcial' => 'Aceptación parcial',
                                    ];

                                    $estadoTexto = $estados[$solicitud->estado]
                                        ?? ucfirst(str_replace('_', ' ', $solicitud->estado));
                                @endphp

                                <article class="rounded-xl border-2 border-black bg-white p-4 sm:p-5">

                                    {{-- Encabezado de solicitud --}}
                                    <div class="flex flex-col gap-3 border-b border-black pb-4 sm:flex-row sm:items-start sm:justify-between">

                                        <div>
                                            <h3 class="text-base font-extrabold text-black">
                                                Solicitud #{{ $solicitud->id_pedido_vendedor }}
                                            </h3>

                                            <p class="mt-1 text-sm text-black">
                                                <span class="font-semibold">Vendedor:</span>
                                                {{ $solicitud->vendedor->usuario->correo ?? 'Vendedor no disponible' }}
                                            </p>

                                            <p class="mt-1 text-sm text-black">
                                                <span class="font-semibold">Subtotal de referencia:</span>
                                                ${{ number_format((float) $solicitud->subtotal_referencia, 2) }}
                                            </p>
                                        </div>

                                        <div class="shrink-0 rounded-xl border-2 border-black bg-white px-4 py-2 text-center">
                                            <p class="text-[11px] font-semibold uppercase tracking-wider text-black">
                                                Estado de solicitud
                                            </p>

                                            <p class="text-sm font-extrabold text-black">
                                                {{ $estadoTexto }}
                                            </p>
                                        </div>

                                    </div>

                                    {{-- Fechas --}}
                                    <div class="grid grid-cols-1 gap-2 border-b border-black py-3.5 text-xs sm:grid-cols-2 sm:text-sm">

                                        <p class="text-black">
                                            <span class="font-semibold">Recibida:</span>
                                            {{ $solicitud->created_at?->format('d/m/Y H:i') ?? 'No disponible' }}
                                        </p>

                                        @if ($solicitud->fecha_limite_respuesta)
                                            <p class="text-black">
                                                <span class="font-semibold">Fecha límite de respuesta:</span>
                                                {{ $solicitud->fecha_limite_respuesta->format('d/m/Y H:i') }}
                                            </p>
                                        @endif

                                        @if ($solicitud->fecha_respuesta)
                                            <p class="text-black">
                                                <span class="font-semibold">Respuesta registrada:</span>
                                                {{ $solicitud->fecha_respuesta->format('d/m/Y H:i') }}
                                            </p>
                                        @endif

                                    </div>

                                    {{-- Productos solicitados --}}
                                    <div class="mt-4 space-y-3">

                                        <h4 class="text-sm font-extrabold uppercase tracking-wider text-black">
                                            Productos solicitados
                                        </h4>

                                        @foreach ($solicitud->detalles as $detalle)

                                            @php
                                                $estadosProducto = [
                                                    'pendiente' => 'Pendiente',
                                                    'aceptado' => 'Aceptado',
                                                    'rechazado' => 'Rechazado',
                                                ];

                                                $estadoProducto = $estadosProducto[$detalle->estado_respuesta]
                                                    ?? ucfirst($detalle->estado_respuesta ?? 'Pendiente');
                                            @endphp

                                            <div class="rounded-xl border border-black bg-white p-4">

                                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">

                                                    <div class="min-w-0">
                                                        <h5 class="text-sm font-extrabold text-black sm:text-base">
                                                            {{ $detalle->nombre_producto }}
                                                        </h5>

                                                        <p class="mt-1 text-xs text-black sm:text-sm">
                                                            Cantidad solicitada: <span class="font-bold">{{ $detalle->cantidad }}</span>
                                                            · Precio unitario: ${{ number_format((float) $detalle->precio_unitario_referencia, 2) }}
                                                        </p>

                                                        <p class="mt-1 text-xs font-bold text-black sm:text-sm">
                                                            Importe de referencia:
                                                            ${{ number_format((float) $detalle->precio_unitario_referencia * $detalle->cantidad, 2) }}
                                                        </p>
                                                    </div>

                                                    <div class="shrink-0 rounded-lg border border-black bg-white px-3 py-1.5 text-xs font-extrabold text-black">
                                                        {{ $estadoProducto }}
                                                    </div>

                                                </div>

                                                {{-- Respuesta del vendedor --}}
                                                @if ($detalle->fecha_respuesta)
                                                    <div class="mt-3.5 border-t border-black pt-3 text-xs sm:text-sm">

                                                        <p class="text-black">
                                                            <span class="font-semibold">Fecha de respuesta:</span>
                                                            {{ $detalle->fecha_respuesta->format('d/m/Y H:i') }}
                                                        </p>

                                                        @if ($detalle->motivo_respuesta)
                                                            <p class="mt-1.5 text-black">
                                                                <span class="font-semibold">Motivo:</span>
                                                                {{ $detalle->motivo_respuesta }}
                                                            </p>
                                                        @endif

                                                        @if ($detalle->accion_publicacion)
                                                            <p class="mt-1.5 text-black">
                                                                <span class="font-semibold">Decisión sobre la publicación:</span>
                                                                {{ ucfirst($detalle->accion_publicacion) }}
                                                            </p>
                                                        @endif

                                                        @if ($detalle->justificacion_publicacion)
                                                            <p class="mt-1.5 text-black">
                                                                <span class="font-semibold">Justificación:</span>
                                                                {{ $detalle->justificacion_publicacion }}
                                                            </p>
                                                        @endif

                                                    </div>
                                                @elseif ($detalle->estado_respuesta === 'pendiente')
                                                    <p class="mt-3 border-t border-black pt-3 text-xs text-black sm:text-sm">
                                                        El vendedor todavía no registra una respuesta para este producto.
                                                    </p>
                                                @endif

                                                {{-- Historial de respuestas del producto --}}
                                                @if ($detalle->historialRespuestas->isNotEmpty())
                                                    <details class="mt-3.5 border-t border-black pt-3 text-xs sm:text-sm">
                                                        <summary class="cursor-pointer font-bold text-black">
                                                            Ver historial de respuestas
                                                        </summary>

                                                        <div class="mt-3 space-y-2.5">
                                                            @foreach ($detalle->historialRespuestas->sortByDesc('fecha_respuesta') as $historial)
                                                                <div class="rounded-lg border border-black p-3 text-xs sm:text-sm">

                                                                    <p class="text-black">
                                                                        <span class="font-semibold">Cambio:</span>
                                                                        {{ ucfirst($historial->estado_anterior) }}
                                                                        →
                                                                        {{ ucfirst($historial->estado_nuevo) }}
                                                                    </p>

                                                                    <p class="mt-1 text-black">
                                                                        <span class="font-semibold">Fecha:</span>
                                                                        {{ $historial->fecha_respuesta?->format('d/m/Y H:i') ?? 'No disponible' }}
                                                                    </p>

                                                                    @if ($historial->motivo_respuesta)
                                                                        <p class="mt-1 text-black">
                                                                            <span class="font-semibold">Motivo:</span>
                                                                            {{ $historial->motivo_respuesta }}
                                                                        </p>
                                                                    @endif

                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </details>
                                                @endif

                                            </div>

                                        @endforeach

                                    </div>

                                    {{-- Historial de estados de la solicitud --}}
                                    @if ($solicitud->historialEstados->isNotEmpty())
                                        <details class="mt-4 border-t border-black pt-3.5 text-xs sm:text-sm">
                                            <summary class="cursor-pointer font-bold text-black">
                                                Historial de la solicitud
                                            </summary>

                                            <div class="mt-3 space-y-2.5">
                                                @foreach ($solicitud->historialEstados->sortByDesc('fecha_cambio') as $historial)
                                                    <div class="rounded-lg border border-black p-3 text-xs sm:text-sm">

                                                        <p class="font-bold text-black">
                                                            {{ ucfirst(str_replace('_', ' ', $historial->estado)) }}
                                                        </p>

                                                        <p class="mt-1 text-black">
                                                            {{ $historial->comentario ?? 'Cambio de estado registrado.' }}
                                                        </p>

                                                        <p class="mt-1 text-black">
                                                            {{ $historial->fecha_cambio?->format('d/m/Y H:i') ?? 'Fecha no disponible' }}
                                                        </p>

                                                    </div>
                                                @endforeach
                                            </div>
                                        </details>
                                    @endif

                                </article>

                            @endforeach

                        </div>

                    </section>
                @else
                    <section class="flex min-h-80 items-center justify-center rounded-2xl border-2 border-black bg-white p-8 text-center lg:col-span-7">
                        <div>
                            <h2 class="text-xl font-extrabold text-black">
                                Selecciona un pedido
                            </h2>

                            <p class="mt-2 text-sm text-black">
                                Pulsa «Ver info» en cualquiera de tus pedidos
                                para consultar sus productos, vendedores y respuestas.
                            </p>
                        </div>
                    </section>
                @endif

            </div>

        @endif

    </main>

</div>

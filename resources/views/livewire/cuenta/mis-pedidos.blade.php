<div class="min-h-screen bg-kubi-background text-kubi-text">

    <div>
        {{-- ENCABEZADO PRINCIPAL --}}
        <header class="border-b border-kubi-border bg-kubi-surface">
            <div class="mx-auto flex max-w-7xl flex-col items-center gap-4 px-4 py-4 sm:flex-row">

                <a href="{{ route('home') }}"
                   class="shrink-0 text-3xl font-bold tracking-tight">
                    //KUBI\\
                </a>

                <form action="{{ route('home') }}" method="GET"
                      class="w-full flex-1 sm:px-8">
                    <label for="busqueda-kubi" class="sr-only">
                        Buscar productos
                    </label>

                    <input
                        id="busqueda-kubi"
                        name="busqueda"
                        type="search"
                        value="{{ request('busqueda') }}"
                        placeholder="Buscar productos..."
                        class="w-full rounded-lg border border-kubi-border-strong bg-kubi-surface px-4 py-3 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                    >
                </form>

                <div class="shrink-0">
                    @auth
                        <a href="{{ route('cuenta.perfil') }}"
                           class="rounded-lg border border-kubi-border-strong px-5 py-3 text-sm font-medium hover:bg-kubi-sky-soft">
                            Mi cuenta
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="rounded-lg border border-kubi-border-strong px-5 py-3 text-sm font-medium hover:bg-kubi-sky-soft">
                            Iniciar sesión
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        {{-- SEGUNDA BARRA DE NAVEGACIÓN --}}
        <nav class="border-b border-kubi-border bg-kubi-surface">
            <div class="mx-auto flex max-w-7xl items-center justify-center gap-12 overflow-x-auto px-4 py-3 text-sm font-medium whitespace-nowrap">

                {{-- SELECTOR DE CATEGORÍAS --}}
                <form action="{{ route('home') }}" method="GET" class="shrink-0">
                    <select
                        name="categoriaSeleccionada"
                        onchange="this.form.submit()"
                        class="rounded-lg border border-kubi-border-strong bg-kubi-surface px-3 py-2 text-sm font-medium outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                    >
                        <option value="">Categorías</option>

                        @foreach ($categorias as $categoria)
                            <option
                                value="{{ $categoria->id_categoria }}"
                                @selected(request('categoriaSeleccionada') == $categoria->id_categoria)
                            >
                                {{ $categoria->nombre }}
                            </option>
                        @endforeach
                    </select>
                </form>

                {{-- ENLACES DE NAVEGACIÓN --}}
                <a href="{{ route('home') }}" class="shrink-0 text-kubi-navy">
                    Inicio
                </a>

                <a href="{{ route('carrito.index') }}"
                   class="shrink-0 text-kubi-navy hover:text-kubi-muted">
                    Carrito
                </a>

                <a href="{{ route('cuenta.notificaciones') }}"
                   class="shrink-0 text-kubi-navy hover:text-kubi-muted">
                    Notificaciones
                </a>

                <a href="{{ route('cuenta.favoritos') }}"
                   class="shrink-0 text-kubi-navy hover:text-kubi-muted">
                    Favoritos
                </a>

                <a href="{{ route('cuenta.pedidos') }}"
                   class="shrink-0 text-kubi-navy hover:text-kubi-muted">
                    Mis pedidos
                </a>

            </div>
        </nav>
    </div>

    {{-- CONTENIDO DE MIS PEDIDOS --}}
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

        {{-- Encabezado --}}
        <header class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-kubi-text">
                    Mis pedidos
                </h1>

                <p class="mt-1.5 text-sm text-kubi-text">
                    Consulta tus solicitudes, revisa las respuestas de los vendedores
                    y conoce el estado de cada producto.
                </p>
            </div>

            <a
                href="{{ route('home') }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border-2 border-kubi-border-strong bg-kubi-surface px-4 py-2.5 text-sm font-bold text-kubi-text transition hover:bg-kubi-sky-soft"
            >
                ← Volver a la tienda
            </a>
        </header>

        @if ($pedidos->isEmpty())

            {{-- Estado vacío --}}
            <section class="rounded-2xl border-2 border-kubi-border-strong bg-kubi-surface px-6 py-14 text-center">

                <h2 class="text-xl font-extrabold text-kubi-text">
                    Todavía no tienes pedidos
                </h2>

                <p class="mx-auto mt-2 max-w-md text-sm text-kubi-text">
                    Cuando solicites productos desde tu carrito, aparecerán aquí.
                </p>

                <a
                    href="{{ route('carrito.index') }}"
                    class="mt-6 inline-flex items-center justify-center rounded-xl border-2 border-kubi-border-strong bg-kubi-surface px-6 py-3 text-sm font-bold text-kubi-text transition hover:bg-kubi-sky-soft"
                >
                    Ir a mi carrito
                </a>

            </section>

        @else

            {{-- Diseño de 2 columnas estilo maestro-detalle --}}
            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">

                {{-- COLUMNA IZQUIERDA: Lista compacta de pedidos --}}
                <section class="space-y-4 lg:col-span-5">

                    @foreach ($pedidos as $pedido)
                        @php
                            $esActivo = $pedidoSeleccionadoId === $pedido->id_pedido;
                        @endphp

                        <article class="rounded-2xl bg-kubi-surface p-5 transition {{ $esActivo ? 'border-2 border-kubi-border-strong shadow-sm' : 'border border-kubi-border-strong' }}">

                            <header class="flex items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-extrabold text-kubi-text">
                                        Pedido #{{ $pedido->id_pedido }}
                                    </h2>

                                    <p class="mt-1 text-xs font-medium text-kubi-text">
                                        {{ $pedido->fecha_solicitud?->format('d/m/Y H:i') ?? 'Fecha no disponible' }}
                                    </p>
                                </div>

                                <span class="shrink-0 rounded-full border border-kubi-border-strong bg-kubi-surface px-3 py-1 text-xs font-bold text-kubi-text">
                                    {{ $pedido->pedidos_vendedor_count }} {{ $pedido->pedidos_vendedor_count === 1 ? 'solicitud' : 'solicitudes' }}
                                </span>
                            </header>

                            <footer class="mt-4 flex items-center justify-between gap-3 border-t border-kubi-border-strong pt-3.5">
                                <div>
                                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-kubi-text">
                                        Total de referencia
                                    </span>
                                    <p class="text-base font-extrabold text-kubi-text">
                                        ${{ number_format((float) $pedido->total_referencia, 2) }} MXN
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    wire:click="verPedido({{ $pedido->id_pedido }})"
                                    wire:loading.attr="disabled"
                                    wire:target="verPedido"
                                    class="rounded-xl border-2 border-kubi-border-strong bg-kubi-surface px-4 py-2 text-xs font-bold text-kubi-text transition hover:bg-kubi-sky-soft disabled:opacity-50"
                                >
                                    <span wire:loading.remove wire:target="verPedido">
                                        Ver info
                                    </span>

                                    <span wire:loading wire:target="verPedido">
                                        Cargando...
                                    </span>
                                </button>
                            </footer>

                        </article>
                    @endforeach

                    {{-- Paginación --}}
                    <div class="pt-4">
                        {{ $pedidos->links() }}
                    </div>

                </section>

                {{-- COLUMNA DERECHA: Detalle completo del pedido seleccionado --}}
                @if ($pedidoActivo)
                    <section class="overflow-hidden rounded-2xl border-2 border-kubi-border-strong bg-kubi-surface lg:col-span-7">

                        {{-- Cabecera del detalle --}}
                        <header class="border-b-2 border-kubi-border-strong p-5 sm:p-6">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">

                                <div>
                                    <span class="block text-xs font-bold uppercase tracking-wider text-kubi-text">
                                        Detalle del pedido
                                    </span>

                                    <h2 class="mt-1 text-2xl font-extrabold text-kubi-text">
                                        Pedido #{{ $pedidoActivo->id_pedido }}
                                    </h2>

                                    <p class="mt-1 text-sm text-kubi-text">
                                        <span class="font-semibold">Fecha de solicitud:</span>
                                        {{ $pedidoActivo->fecha_solicitud?->format('d/m/Y H:i') ?? 'No disponible' }}
                                    </p>
                                </div>

                                <div class="sm:text-right">
                                    <span class="block text-xs font-semibold uppercase tracking-wider text-kubi-text">
                                        Total de referencia
                                    </span>

                                    <p class="mt-1 text-2xl font-extrabold text-kubi-text">
                                        ${{ number_format((float) $pedidoActivo->total_referencia, 2) }} MXN
                                    </p>
                                </div>

                            </div>
                        </header>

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
                                        ?? ucfirst(str_replace('\_', ' ', $solicitud->estado));
                                @endphp

                                <article class="rounded-xl border-2 border-kubi-border-strong bg-kubi-surface p-4 sm:p-5">

                                    {{-- Encabezado de solicitud --}}
                                    <header class="flex flex-col gap-3 border-b border-kubi-border-strong pb-4 sm:flex-row sm:items-start sm:justify-between">

                                        <div>
                                            <h3 class="text-base font-extrabold text-kubi-text">
                                                Solicitud #{{ $solicitud->id_pedido_vendedor }}
                                            </h3>

                                            <p class="mt-1 text-sm text-kubi-text">
                                                <span class="font-semibold">Vendedor:</span>
                                                {{ $solicitud->vendedor->usuario->correo ?? 'Vendedor no disponible' }}
                                            </p>

                                            <p class="mt-1 text-sm text-kubi-text">
                                                <span class="font-semibold">Subtotal de referencia:</span>
                                                ${{ number_format((float) $solicitud->subtotal_referencia, 2) }}
                                            </p>
                                        </div>

                                        <div class="shrink-0 rounded-xl border-2 border-kubi-border-strong bg-kubi-surface px-4 py-2 text-center">
                                            <p class="text-[11px] font-semibold uppercase tracking-wider text-kubi-text">
                                                Estado de solicitud
                                            </p>

                                            <p class="text-sm font-extrabold text-kubi-text">
                                                {{ $estadoTexto }}
                                            </p>
                                        </div>

                                    </header>

                                    {{-- Fechas --}}
                                    <div class="grid grid-cols-1 gap-2 border-b border-kubi-border-strong py-3.5 text-xs sm:grid-cols-2 sm:text-sm">

                                        <p class="text-kubi-text">
                                            <span class="font-semibold">Recibida:</span>
                                            {{ $solicitud->created_at?->format('d/m/Y H:i') ?? 'No disponible' }}
                                        </p>

                                        @if ($solicitud->fecha_limite_respuesta)
                                            <p class="text-kubi-text">
                                                <span class="font-semibold">Fecha límite de respuesta:</span>
                                                {{ $solicitud->fecha_limite_respuesta->format('d/m/Y H:i') }}
                                            </p>
                                        @endif

                                        @if ($solicitud->fecha_respuesta)
                                            <p class="text-kubi-text">
                                                <span class="font-semibold">Respuesta registrada:</span>
                                                {{ $solicitud->fecha_respuesta->format('d/m/Y H:i') }}
                                            </p>
                                        @endif

                                    </div>

                                    {{-- CÓDIGO DE ENTREGA DE ESTA TIENDA --}}
                                    @if ($solicitud->fecha_entrega)
                                        <div class="mt-4 rounded-xl border border-kubi-success/30 bg-kubi-success-soft p-4">
                                            <p class="text-xs font-bold uppercase tracking-wide text-kubi-success">
                                                Entrega confirmada
                                            </p>

                                            <p class="mt-1 text-sm font-semibold text-kubi-success">
                                                El vendedor confirmó la entrega de los productos de esta tienda.
                                            </p>

                                            <p class="mt-2 text-xs text-kubi-success">
                                                Fecha de confirmación:
                                                {{ $solicitud->fecha_entrega->format('d/m/Y H:i') }}
                                            </p>
                                        </div>

                                    @elseif ($solicitud->codigo_entrega)
                                        <div class="mt-4 rounded-xl border-2 border-kubi-border-strong bg-kubi-surface-soft p-4">
                                            <p class="text-xs font-bold uppercase tracking-wide text-kubi-navy">
                                                Código de entrega
                                            </p>

                                            <p class="mt-1 text-sm text-kubi-navy">
                                                Comparte este código con el vendedor de esta tienda cuando recibas tus productos.
                                            </p>

                                            <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                                <span class="text-3xl font-extrabold tracking-[0.25em] text-kubi-navy">
                                                    {{ $solicitud->codigo_entrega }}
                                                </span>

                                                <span class="text-xs font-medium text-kubi-muted">
                                                    Solicitud #{{ $solicitud->id_pedido_vendedor }}
                                                </span>
                                            </div>

                                            <p class="mt-2 text-xs text-kubi-muted">
                                                Este código corresponde únicamente a esta tienda.
                                            </p>
                                        </div>
                                    @endif

                                    {{-- Punto de entrega guardado al solicitar --}}
                                    <div class="mt-4 rounded-xl border border-kubi-border-strong bg-kubi-surface-soft p-4">
                                        <p class="text-xs font-bold uppercase tracking-wide text-kubi-navy">
                                            Punto de entrega de esta solicitud
                                        </p>

                                        <p class="mt-2 text-sm text-kubi-navy">
                                            {{ $solicitud->punto_entrega ?: 'No se registró un punto de entrega para esta solicitud.' }}
                                        </p>
                                    </div>

                                    {{-- Productos solicitados --}}
                                    <section class="mt-4 space-y-3">

                                        <h4 class="text-sm font-extrabold uppercase tracking-wider text-kubi-text">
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

                                            <article class="rounded-xl border border-kubi-border-strong bg-kubi-surface p-4">

                                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">

                                                    <div class="min-w-0">
                                                        <h5 class="text-sm font-extrabold text-kubi-text sm:text-base">
                                                            {{ $detalle->nombre_producto }}
                                                        </h5>

                                                        <p class="mt-1 text-xs text-kubi-text sm:text-sm">
                                                            Cantidad solicitada: <span class="font-bold">{{ $detalle->cantidad }}</span>
                                                            · Precio unitario: ${{ number_format((float) $detalle->precio_unitario_referencia, 2) }}
                                                        </p>

                                                        <p class="mt-1 text-xs font-bold text-kubi-text sm:text-sm">
                                                            Importe de referencia:
                                                            ${{ number_format((float) $detalle->precio_unitario_referencia * $detalle->cantidad, 2) }}
                                                        </p>
                                                    </div>

                                                    <div class="shrink-0 rounded-lg border border-kubi-border-strong bg-kubi-surface px-3 py-1.5 text-xs font-extrabold text-kubi-text">
                                                        {{ $estadoProducto }}
                                                    </div>

                                                </div>

                                                {{-- Respuesta del vendedor --}}
                                                @if ($detalle->fecha_respuesta)
                                                    <div class="mt-3.5 border-t border-kubi-border-strong pt-3 text-xs sm:text-sm">

                                                        <p class="text-kubi-text">
                                                            <span class="font-semibold">Fecha de respuesta:</span>
                                                            {{ $detalle->fecha_respuesta->format('d/m/Y H:i') }}
                                                        </p>

                                                        @if ($detalle->motivo_respuesta)
                                                            <p class="mt-1.5 text-kubi-text">
                                                                <span class="font-semibold">Motivo:</span>
                                                                {{ $detalle->motivo_respuesta }}
                                                            </p>
                                                        @endif

                                                        @if ($detalle->accion_publicacion)
                                                            <p class="mt-1.5 text-kubi-text">
                                                                <span class="font-semibold">Decisión sobre la publicación:</span>
                                                                {{ ucfirst($detalle->accion_publicacion) }}
                                                            </p>
                                                        @endif

                                                        @if ($detalle->justificacion_publicacion)
                                                            <p class="mt-1.5 text-kubi-text">
                                                                <span class="font-semibold">Justificación:</span>
                                                                {{ $detalle->justificacion_publicacion }}
                                                            </p>
                                                        @endif

                                                    </div>
                                                @elseif ($detalle->estado_respuesta === 'pendiente')
                                                    <p class="mt-3 border-t border-kubi-border-strong pt-3 text-xs text-kubi-text sm:text-sm">
                                                        El vendedor todavía no registra una respuesta para este producto.
                                                    </p>
                                                @endif

                                                {{-- Historial de respuestas del producto --}}
                                                @if ($detalle->historialRespuestas->isNotEmpty())
                                                    <details class="mt-3.5 border-t border-kubi-border-strong pt-3 text-xs sm:text-sm">
                                                        <summary class="cursor-pointer font-bold text-kubi-text">
                                                            Ver historial de respuestas
                                                        </summary>

                                                        <div class="mt-3 space-y-2.5">
                                                            @foreach ($detalle->historialRespuestas->sortByDesc('fecha_respuesta') as $historial)
                                                                <div class="rounded-lg border border-kubi-border-strong p-3 text-xs sm:text-sm">

                                                                    <p class="text-kubi-text">
                                                                        <span class="font-semibold">Cambio:</span>
                                                                        {{ ucfirst($historial->estado_anterior) }}
                                                                        →
                                                                        {{ ucfirst($historial->estado_nuevo) }}
                                                                    </p>

                                                                    <p class="mt-1 text-kubi-text">
                                                                        <span class="font-semibold">Fecha:</span>
                                                                        {{ $historial->fecha_respuesta?->format('d/m/Y H:i') ?? 'No disponible' }}
                                                                    </p>

                                                                    @if ($historial->motivo_respuesta)
                                                                        <p class="mt-1 text-kubi-text">
                                                                            <span class="font-semibold">Motivo:</span>
                                                                            {{ $historial->motivo_respuesta }}
                                                                        </p>
                                                                    @endif

                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </details>
                                                @endif

                                            </article>

                                        @endforeach

                                    </section>

                                    {{-- Historial de estados de la solicitud --}}
                                    @if ($solicitud->historialEstados->isNotEmpty())
                                        <details class="mt-4 border-t border-kubi-border-strong pt-3.5 text-xs sm:text-sm">
                                            <summary class="cursor-pointer font-bold text-kubi-text">
                                                Historial de la solicitud
                                            </summary>

                                            <div class="mt-3 space-y-2.5">
                                                @foreach ($solicitud->historialEstados->sortByDesc('fecha_cambio') as $historial)
                                                    <div class="rounded-lg border border-kubi-border-strong p-3 text-xs sm:text-sm">

                                                        <p class="font-bold text-kubi-text">
                                                            {{ ucfirst(str_replace('\_', ' ', $historial->estado)) }}
                                                        </p>

                                                        <p class="mt-1 text-kubi-text">
                                                            {{ $historial->comentario ?? 'Cambio de estado registrado.' }}
                                                        </p>

                                                        <p class="mt-1 text-kubi-text">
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
                    <section class="flex min-h-80 items-center justify-center rounded-2xl border-2 border-kubi-border-strong bg-kubi-surface p-8 text-center lg:col-span-7">
                        <div>
                            <h2 class="text-xl font-extrabold text-kubi-text">
                                Selecciona un pedido
                            </h2>

                            <p class="mt-2 text-sm text-kubi-text">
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

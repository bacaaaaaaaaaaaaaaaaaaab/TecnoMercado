<div>
    <div class="min-h-screen bg-slate-50 text-slate-900">
        <div>
            {{-- ENCABEZADO PRINCIPAL --}}
            <header class="border-b border-slate-200 bg-white">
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
                            class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                        >
                    </form>

                    <div class="shrink-0">
                        @auth
                            <a href="{{ route('cuenta.perfil') }}"
                               class="rounded-lg border border-slate-300 px-5 py-3 text-sm font-medium hover:bg-slate-100">
                                Mi cuenta
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               class="rounded-lg border border-slate-300 px-5 py-3 text-sm font-medium hover:bg-slate-100">
                                Iniciar sesión
                            </a>
                        @endauth
                    </div>
                </div>
            </header>

            {{-- SEGUNDA BARRA DE NAVEGACIÓN --}}
            <nav class="border-b border-slate-200 bg-white">
                <div class="mx-auto flex max-w-7xl items-center justify-center gap-12 overflow-x-auto px-4 py-3 text-sm font-medium whitespace-nowrap">

                    {{-- SELECTOR DE CATEGORÍAS --}}
                    <form action="{{ route('home') }}" method="GET" class="shrink-0">
                        <select
                            name="categoriaSeleccionada"
                            onchange="this.form.submit()"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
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
                    <a href="{{ route('home') }}" class="shrink-0 text-slate-900">
                        Inicio
                    </a>

                    <a href="{{ route('carrito.index') }}"
                       class="shrink-0 text-slate-900 hover:text-slate-500">
                        Carrito
                    </a>

                    <a href="{{ route('cuenta.notificaciones') }}"
                       class="shrink-0 text-slate-900 hover:text-slate-500">
                        Notificaciones
                    </a>

                    <a href="{{ route('cuenta.favoritos') }}"
                       class="shrink-0 text-slate-900 hover:text-slate-500">
                        Favoritos
                    </a>

                    <a href="{{ route('cuenta.pedidos') }}"
                       class="shrink-0 text-slate-900 hover:text-slate-500">
                        Mis pedidos
                    </a>

                </div>
            </nav>
        </div>

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

            {{-- ENCABEZADO DE LA SECCIÓN --}}
            <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        KUBI · Panel de vendedor
                    </p>

                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        Solicitudes recibidas
                    </h1>

                    <p class="mt-2 text-sm text-slate-600">
                        Revisa los productos solicitados y registra tu respuesta para cada uno.
                    </p>
                </div>

                <a href="{{ route('vendedor.perfil') }}"
                   class="inline-flex shrink-0 items-center text-sm font-medium text-slate-600 hover:text-black">
                    ← Volver al panel del vendedor
                </a>
            </div>

            {{-- MENSAJES DE ESTADO --}}
            @if (session()->has('mensaje_exito'))
                <p role="status" class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">
                    {{ session('mensaje_exito') }}
                </p>
            @endif

            @if (session()->has('mensaje_error'))
                <p role="alert" class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                    {{ session('mensaje_error') }}
                </p>
            @endif

            {{-- LISTADO DE SOLICITUDES --}}
            <div class="space-y-6">
                @forelse ($solicitudes as $solicitud)
                    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

                        {{-- CABECERA DE LA SOLICITUD --}}
                        <article class="border-b border-slate-200 bg-slate-100 p-6">
                            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-lg font-bold text-slate-900">
                                    Solicitud #{{ $solicitud->id_pedido_vendedor }}
                                </h2>

                                <span class="inline-flex rounded-full border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700">
                                    {{ ucfirst(str_replace('_', ' ', $solicitud->estado)) }}
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        Pedido general
                                    </p>
                                    <p class="mt-1 text-sm font-medium text-slate-900">
                                        #{{ $solicitud->id_pedido }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        Comprador
                                    </p>
                                    <p class="mt-1 break-all text-sm font-medium text-slate-900">
                                        {{ $solicitud->pedido->comprador->correo ?? 'Comprador no disponible' }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        Recibida
                                    </p>
                                    <p class="mt-1 text-sm font-medium text-slate-900">
                                        {{ $solicitud->created_at?->format('d/m/Y H:i') ?? 'Fecha no disponible' }}
                                    </p>
                                </div>

                                @if ($solicitud->fecha_limite_respuesta)
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                            Fecha límite
                                        </p>
                                        <p class="mt-1 text-sm font-medium text-slate-900">
                                            {{ $solicitud->fecha_limite_respuesta->format('d/m/Y H:i') }}
                                        </p>
                                    </div>
                                @endif
                            </div>
                        </article>

                        {{-- DETALLES DE PRODUCTOS EN LA SOLICITUD --}}
                        <div class="divide-y divide-slate-200">
                            @foreach ($solicitud->detalles as $detalle)
                                <article class="p-6">
                                    <div class="grid grid-cols-4 gap-6">

                                        {{-- INFORMACIÓN DEL PRODUCTO (MITAD IZQUIERDA) --}}
                                        <div class="col-span-2 flex flex-col justify-between rounded-xl border border-slate-200 bg-slate-50 p-5">
                                            <div>
                                                <span class="inline-flex rounded-full border border-slate-300 bg-white px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                                    Estado: {{ ucfirst($detalle->estado_respuesta ?? 'pendiente') }}
                                                </span>

                                                <h3 class="mt-3 text-lg font-bold text-slate-900">
                                                    {{ $detalle->nombre_producto }}
                                                </h3>

                                                <div class="mt-4 grid grid-cols-2 gap-4 border-t border-slate-200 pt-4">
                                                    <div>
                                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                                            Cantidad solicitada
                                                        </p>
                                                        <p class="mt-1 text-sm font-semibold text-slate-900">
                                                            {{ $detalle->cantidad }} unidades
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                                            Precio unitario de referencia
                                                        </p>
                                                        <p class="mt-1 text-sm font-semibold text-slate-900">
                                                            ${{ number_format((float) $detalle->precio_unitario_referencia, 2) }} MXN
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- FORMULARIO DE RESPUESTA (MITAD DERECHA) --}}
                                        <div class="col-span-2 flex flex-col justify-center rounded-xl border border-slate-200 bg-white p-5">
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
                                                    <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700">
                                                        El plazo para responder esta solicitud ha vencido.
                                                    </div>
                                                @else
                                                    <div class="space-y-4">
                                                        <div class="grid grid-cols-2 gap-4">
                                                            <div>
                                                                <label for="disponibilidad-{{ $idDetalle }}" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">
                                                                    ¿El producto está disponible?
                                                                </label>

                                                                <select
                                                                    id="disponibilidad-{{ $idDetalle }}"
                                                                    wire:model.live="respuestas.{{ $idDetalle }}.disponibilidad_producto"
                                                                    class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                                                                >
                                                                    <option value="1">Sí, está disponible</option>
                                                                    <option value="0">No está disponible</option>
                                                                </select>

                                                                @error("respuestas.$idDetalle.disponibilidad_producto")
                                                                <p role="alert" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                                                @enderror
                                                            </div>

                                                            <div>
                                                                <label for="decision-{{ $idDetalle }}" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">
                                                                    Respuesta al comprador
                                                                </label>

                                                                <select
                                                                    id="decision-{{ $idDetalle }}"
                                                                    wire:model="respuestas.{{ $idDetalle }}.estado_respuesta"
                                                                    class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                                                                >
                                                                    <option value="aceptado">Aceptar producto</option>
                                                                    <option value="rechazado">Rechazar producto</option>
                                                                </select>

                                                                @error("respuestas.$idDetalle.estado_respuesta")
                                                                <p role="alert" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                                                @enderror
                                                            </div>
                                                        </div>

                                                        @if (
                                                            ($respuesta['estado_respuesta'] ?? 'aceptado') === 'rechazado'
                                                            || ($respuesta['disponibilidad_producto'] ?? '1') === '0'
                                                        )
                                                            <div>
                                                                <label for="motivo-{{ $idDetalle }}" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">
                                                                    Motivo del rechazo
                                                                </label>

                                                                <textarea
                                                                    id="motivo-{{ $idDetalle }}"
                                                                    wire:model="respuestas.{{ $idDetalle }}.motivo_respuesta"
                                                                    rows="3"
                                                                    placeholder="Explica brevemente el motivo al comprador..."
                                                                    class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                                                                ></textarea>

                                                                @error("respuestas.$idDetalle.motivo_respuesta")
                                                                <p role="alert" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                                                @enderror
                                                            </div>
                                                        @endif

                                                        @if (($respuesta['disponibilidad_producto'] ?? '1') === '0')
                                                            <div>
                                                                <label for="accion-{{ $idDetalle }}" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">
                                                                    ¿Qué deseas hacer con la publicación?
                                                                </label>

                                                                <select
                                                                    id="accion-{{ $idDetalle }}"
                                                                    wire:model="respuestas.{{ $idDetalle }}.accion_publicacion"
                                                                    class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                                                                >
                                                                    <option value="">Selecciona una opción</option>
                                                                    <option value="mantener">Mantener publicada</option>
                                                                    <option value="pausar">Pausar durante siete días</option>
                                                                    <option value="retirar">Retirar de la tienda</option>
                                                                </select>

                                                                @error("respuestas.$idDetalle.accion_publicacion")
                                                                <p role="alert" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                                                @enderror
                                                            </div>

                                                            @if (($respuesta['accion_publicacion'] ?? '') === 'mantener')
                                                                <div>
                                                                    <label for="justificacion-{{ $idDetalle }}" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">
                                                                        Justificación para mantener la publicación
                                                                    </label>

                                                                    <textarea
                                                                        id="justificacion-{{ $idDetalle }}"
                                                                        wire:model="respuestas.{{ $idDetalle }}.justificacion_publicacion"
                                                                        rows="3"
                                                                        placeholder="Indica por qué la publicación debe seguir visible..."
                                                                        class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                                                                    ></textarea>

                                                                    @error("respuestas.$idDetalle.justificacion_publicacion")
                                                                    <p role="alert" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                                                    @enderror
                                                                </div>
                                                            @endif
                                                        @endif

                                                        @error("respuestas.$idDetalle.inventario")
                                                        <p role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700">{{ $message }}</p>
                                                        @enderror

                                                        <div class="pt-1">
                                                            <button
                                                                type="button"
                                                                wire:click="responder({{ $idDetalle }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="responder({{ $idDetalle }})"
                                                                class="w-full cursor-pointer rounded-lg border border-slate-300 bg-slate-100 px-5 py-2.5 text-sm font-semibold text-slate-900 transition hover:bg-slate-200 disabled:cursor-not-allowed disabled:opacity-50"
                                                            >
                                                                <span wire:loading.remove wire:target="responder({{ $idDetalle }})">
                                                                    Registrar respuesta
                                                                </span>
                                                                <span wire:loading wire:target="responder({{ $idDetalle }})">
                                                                    Procesando...
                                                                </span>
                                                            </button>
                                                        </div>
                                                    </div>
                                                @endif
                                            @else
                                                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                                        Respuesta registrada
                                                    </p>
                                                    <p class="mt-1 text-sm font-bold text-slate-900">
                                                        {{ ucfirst($detalle->estado_respuesta) }}
                                                    </p>

                                                    @if ($detalle->motivo_respuesta)
                                                        <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                                            Motivo
                                                        </p>
                                                        <p class="mt-1 text-sm text-slate-700">
                                                            {{ $detalle->motivo_respuesta }}
                                                        </p>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <section class="rounded-xl border border-slate-200 bg-white p-12 text-center shadow-sm">
                        <h2 class="text-lg font-bold text-slate-900">
                            No tienes solicitudes pendientes
                        </h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Cuando un comprador solicite tus productos, aparecerán aquí.
                        </p>
                    </section>
                @endforelse
            </div>
        </main>
    </div>
</div>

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
                        class="w-full rounded-lg border border-kubi-border-strong bg-kubi-surface px-4 py-3 text-sm outline-none transition focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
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
                        class="rounded-lg border border-kubi-border-strong bg-kubi-surface px-3 py-2 text-sm font-medium outline-none transition focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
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

    {{-- Contenido --}}
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

        {{-- Encabezado de página --}}
        <header class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-3xl font-black tracking-tight text-kubi-text">
                    Carrito de compras
                </h1>

                <p class="mt-2 text-sm text-kubi-text">
                    Revisa los productos que deseas solicitar a los vendedores.
                </p>
            </div>

            <a href="{{ route('home') }}"
               class="inline-flex items-center justify-center rounded-xl border border-kubi-border-strong bg-kubi-surface px-5 py-3 text-sm font-bold text-kubi-text transition hover:bg-kubi-sky-soft">
                <span class="mr-2">←</span>
                Seguir comprando
            </a>
        </header>

        {{-- Mensaje de operación o confirmación de solicitud --}}
        @if ($mensaje !== '')
            <div class="mb-6 rounded-xl border border-kubi-border-strong bg-kubi-sky-soft px-5 py-3 text-sm font-medium text-kubi-text">
                {{ $mensaje }}
            </div>
        @endif

        {{-- Errores de validación del servicio o solicitud --}}
        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-kubi-danger/30 bg-kubi-danger-soft px-5 py-3 text-sm text-kubi-text">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($this->carrito->items->isEmpty())

            {{-- Carrito vacío --}}
            <section class="rounded-2xl border border-kubi-border bg-kubi-surface px-6 py-16 text-center shadow-sm">

                <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-kubi-sky-soft">
                    <svg class="h-12 w-12 text-kubi-text"
                         style="width: 48px; height: 48px;"
                         fill="none"
                         stroke="currentColor"
                         viewBox="0 0 24 24">
                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              stroke-width="1.5"
                              d="M3 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 8H6"/>
                        <circle cx="10" cy="21" r="1"/>
                        <circle cx="18" cy="21" r="1"/>
                    </svg>
                </div>

                <h2 class="mt-6 text-2xl font-bold text-kubi-text">
                    Tu carrito está vacío
                </h2>

                <p class="mx-auto mt-3 max-w-md text-sm leading-6 text-kubi-text">
                    Todavía no has agregado productos. Explora nuestro catálogo y encuentra algo que te interese.
                </p>

                <a href="{{ route('home') }}"
                   class="mt-7 inline-flex rounded-xl border border-kubi-border-strong bg-kubi-surface px-7 py-3 font-bold text-kubi-text transition hover:bg-kubi-sky-soft">
                    Explorar productos
                </a>

            </section>

        @else

            <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-3">

                {{-- Productos agrupados por vendedor --}}
                <section class="space-y-6 lg:col-span-2">

                    @foreach ($this->gruposPorVendedor as $idVendedor => $items)
                        @php
                            $vendedor = $items->first()->producto->vendedor;
                        @endphp

                        <article class="overflow-hidden rounded-2xl border border-kubi-border bg-kubi-surface shadow-sm">

                            {{-- Cabecera del vendedor --}}
                            <header class="border-b border-kubi-border bg-kubi-surface-soft px-5 py-3.5 sm:px-6">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-kubi-sky text-kubi-text">
                                        <svg class="h-5 w-5"
                                             style="width: 20px; height: 20px;"
                                             fill="none"
                                             stroke="currentColor"
                                             viewBox="0 0 24 24">
                                            <path stroke-linecap="round"
                                                  stroke-linejoin="round"
                                                  stroke-width="1.8"
                                                  d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4"/>
                                        </svg>
                                    </div>

                                    <div>
                                        <p class="text-[11px] font-semibold uppercase tracking-wider text-kubi-text">
                                            Productos de
                                        </p>

                                        <h2 class="text-sm font-bold text-kubi-text sm:text-base">
                                            {{ $vendedor->nombre_comercial ?? 'Tienda TecnoMercado' }}
                                        </h2>
                                    </div>
                                </div>
                            </header>

                            {{-- Lista de artículos estilo Mercado Libre --}}
                            <div class="divide-y divide-kubi-border">

                                @foreach ($items as $item)
                                    @php
                                        $producto = $item->producto;
                                        $inventario = $producto->inventario;
                                        $stockDisponible = $inventario
                                            ? $inventario->stock_fisico - $inventario->stock_reservado
                                            : 0;

                                        $productoDisponible = $producto->activo && $stockDisponible > 0;
                                        $subtotalProducto = (float) $producto->precio * $item->cantidad;
                                    @endphp

                                    <article wire:key="carrito-producto-{{ $producto->id_producto }}"
                                             class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">

                                        {{-- Izquierda: Miniatura fija + Información + Acción Eliminar --}}
                                        <div class="flex min-w-0 flex-1 items-start gap-4">

                                            {{-- Imagen cuadrada fija 80x80px --}}
                                            <figure class="h-20 w-20 shrink-0 overflow-hidden rounded-xl border border-kubi-border bg-kubi-surface-soft"
                                                    style="width: 80px; height: 80px; min-width: 80px;">
                                                @if ($producto->imagen_principal)
                                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($producto->imagen_principal) }}"
                                                         alt="{{ $producto->nombre }}"
                                                         style="width: 100%; height: 100%; object-fit: cover;"
                                                         class="h-full w-full object-cover">
                                                @else
                                                    <div class="flex h-full w-full items-center justify-center text-kubi-text">
                                                        <svg class="h-8 w-8"
                                                             style="width: 32px; height: 32px;"
                                                             fill="none"
                                                             stroke="currentColor"
                                                             viewBox="0 0 24 24">
                                                            <path stroke-linecap="round"
                                                                  stroke-linejoin="round"
                                                                  stroke-width="1.5"
                                                                  d="M4 5h16v14H4zM4 15l4-4 4 4 3-3 5 5"/>
                                                        </svg>
                                                    </div>
                                                @endif
                                            </figure>

                                            {{-- Datos del producto --}}
                                            <div class="min-w-0 flex-1">
                                                <h3 class="truncate text-base font-bold text-kubi-text">
                                                    {{ $producto->nombre }}
                                                </h3>

                                                <p class="mt-0.5 text-xs text-kubi-text">
                                                    {{ $producto->categoria->nombre ?? 'Sin categoría' }}
                                                </p>

                                                @unless ($productoDisponible)
                                                    <p class="mt-1 text-xs font-semibold text-kubi-text">
                                                        Producto actualmente no disponible
                                                    </p>
                                                @else
                                                    <p class="mt-1 text-xs text-kubi-text">
                                                        Disponibles: {{ $stockDisponible }}
                                                    </p>
                                                @endunless

                                                {{-- Enlace Eliminar estilo Mercado Libre --}}
                                                <div class="mt-2.5 flex items-center gap-4">
                                                    <button type="button"
                                                            wire:click="quitar({{ $producto->id_producto }})"
                                                            wire:loading.attr="disabled"
                                                            wire:target="quitar({{ $producto->id_producto }})"
                                                            class="text-xs font-bold text-kubi-text transition hover:underline disabled:opacity-50">
                                                        Eliminar
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Derecha: Selector de cantidad + Precio --}}
                                        <div class="flex items-center justify-between gap-6 border-t border-kubi-border pt-3 sm:justify-end sm:border-t-0 sm:pt-0">

                                            {{-- Selector de cantidad compacto --}}
                                            <div class="flex flex-col items-center">
                                                <div class="inline-flex items-center rounded-lg border border-kubi-border-strong bg-kubi-surface">
                                                    <button type="button"
                                                            wire:click="disminuir({{ $producto->id_producto }})"
                                                            wire:loading.attr="disabled"
                                                            wire:target="disminuir({{ $producto->id_producto }})"
                                                            class="px-3 py-1 text-base font-bold text-kubi-text transition hover:bg-kubi-sky-soft disabled:opacity-40">
                                                        −
                                                    </button>

                                                    <span class="min-w-8 text-center text-sm font-bold text-kubi-text">
                                                        {{ $item->cantidad }}
                                                    </span>

                                                    <button type="button"
                                                            wire:click="aumentar({{ $producto->id_producto }})"
                                                            wire:loading.attr="disabled"
                                                            wire:target="aumentar({{ $producto->id_producto }})"
                                                            class="px-3 py-1 text-base font-bold text-kubi-text transition hover:bg-kubi-sky-soft disabled:opacity-40">
                                                        +
                                                    </button>
                                                </div>

                                                <span class="mt-1 text-[11px] text-kubi-text">
                                                    {{ $stockDisponible }} disp.
                                                </span>
                                            </div>

                                            {{-- Precio total del renglón --}}
                                            <div class="min-w-28 text-right">
                                                <p class="text-lg font-black text-kubi-text">
                                                    ${{ number_format($subtotalProducto, 2) }}
                                                </p>

                                                @if ($item->cantidad > 1)
                                                    <p class="text-xs text-kubi-text">
                                                        ${{ number_format((float) $producto->precio, 2) }} c/u
                                                    </p>
                                                @endif
                                            </div>

                                        </div>
                                    </article>
                                @endforeach

                            </div>
                        </article>
                    @endforeach

                </section>

                {{-- Resumen de solicitud --}}
                <aside class="lg:sticky lg:top-6">
                    <section class="rounded-2xl border border-kubi-border bg-kubi-surface p-6 shadow-sm">

                        <h2 class="text-xl font-black text-kubi-text">
                            Resumen de solicitud
                        </h2>

                        <div class="mt-6 space-y-4">

                            <div class="flex justify-between text-sm">
                                <span class="text-kubi-text">
                                    Productos ({{ $this->cantidadTotal }})
                                </span>

                                <span class="font-semibold text-kubi-text">
                                    ${{ number_format((float) $this->subtotal, 2) }}
                                </span>
                            </div>

                            <div class="border-t border-kubi-border pt-4">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-kubi-text">
                                        Total
                                    </span>

                                    <span class="text-2xl font-black text-kubi-text">
                                        ${{ number_format((float) $this->subtotal, 2) }}
                                    </span>
                                </div>

                                <p class="mt-2 text-xs text-kubi-text">
                                    El total corresponde únicamente a los productos seleccionados.
                                </p>
                            </div>

                        </div>


                        {{-- Acciones del carrito: ambos botones a la misma altura --}}
                        <div class="mt-7 grid grid-cols-1 gap-3 sm:grid-cols-2">

                            {{-- Solicitar productos --}}
                            <button type="button"
                                    wire:click="solicitarProductos"
                                    wire:loading.attr="disabled"
                                    wire:target="solicitarProductos"
                                    class="inline-flex min-h-12 items-center justify-center rounded-xl border border-kubi-border-strong bg-kubi-surface px-4 py-3 text-center text-sm font-bold text-kubi-text transition hover:bg-kubi-sky-soft disabled:cursor-not-allowed disabled:opacity-50">

                                <span wire:loading.remove wire:target="solicitarProductos">
                                    Solicitar productos
                                </span>

                                <span wire:loading wire:target="solicitarProductos">
                                    Enviando...
                                </span>
                            </button>

                            {{-- Vaciar carrito --}}
                            <button type="button"
                                    wire:click="vaciar"
                                    wire:loading.attr="disabled"
                                    wire:target="vaciar"
                                    class="inline-flex min-h-12 items-center justify-center rounded-xl border border-kubi-border-strong bg-kubi-surface px-4 py-3 text-center text-sm font-bold text-kubi-text transition hover:bg-kubi-sky-soft disabled:cursor-not-allowed disabled:opacity-50">

                                Vaciar carrito
                            </button>

                        </div>

                        <p class="mt-5 text-center text-xs leading-5 text-kubi-text">
                            Al solicitar, se enviará una petición pendiente a cada vendedor y podrás consultar su estado en «Mis pedidos».
                        </p>

                    </section>
                </aside>

            </div>

        @endif

        {{-- Ventanas flotantes del carrito --}}
        @if ($modal !== null)

            <div class="fixed inset-0 z-50 flex items-center justify-center bg-kubi-navy/60 px-4 py-6 backdrop-blur-sm"
                 wire:key="modal-carrito-{{ $modal }}">

                <div class="w-full max-w-md rounded-3xl border-2 border-kubi-border-strong bg-kubi-surface p-6 text-center shadow-2xl">

                    @if ($modal === 'confirmar-solicitud')

                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-kubi-sky"
                             style="width: 64px; height: 64px;">
                            <svg class="h-8 w-8 text-kubi-text"
                                 style="width: 32px; height: 32px;"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                      d="M3 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 8H6"/>
                                <circle cx="10" cy="21" r="1"/>
                                <circle cx="18" cy="21" r="1"/>
                            </svg>
                        </div>

                        <h2 class="mt-4 text-xl font-black text-kubi-text">
                            ¿Solicitar productos?
                        </h2>

                        <p class="mt-2 text-sm leading-6 text-kubi-text">
                            Se enviará una solicitud a los vendedores de los productos que tienes en tu carrito.
                            Podrás consultar sus respuestas en Mis pedidos.
                        </p>

                        <div class="mt-6 grid grid-cols-2 gap-3">

                            {{-- Rechazar solicitud --}}
                            <button type="button"
                                    wire:click="$set('modal', null)"
                                    class="rounded-xl border border-kubi-border-strong bg-kubi-surface px-4 py-2.5 text-sm font-bold text-kubi-text transition hover:bg-kubi-sky-soft">
                                Rechazar
                            </button>

                            {{-- Aceptar solicitud --}}
                            <button type="button"
                                    wire:click="confirmarSolicitud"
                                    wire:loading.attr="disabled"
                                    wire:target="confirmarSolicitud"
                                    class="rounded-xl border border-kubi-border-strong bg-kubi-surface px-4 py-2.5 text-sm font-bold text-kubi-text transition hover:bg-kubi-sky-soft disabled:opacity-50">
                                <span wire:loading.remove wire:target="confirmarSolicitud">
                                    Aceptar
                                </span>
                                <span wire:loading wire:target="confirmarSolicitud">
                                    Enviando...
                                </span>
                            </button>

                        </div>

                    @elseif ($modal === 'solicitud-exitosa')

                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-kubi-success-soft"
                             style="width: 64px; height: 64px;">
                            <svg class="h-9 w-9 text-kubi-text"
                                 style="width: 36px; height: 36px;"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                      d="m5 12 4 4L19 6"/>
                            </svg>
                        </div>

                        <h2 class="mt-4 text-xl font-black text-kubi-text">
                            ¡Solicitud enviada!
                        </h2>

                        <p class="mt-2 text-sm leading-5 text-kubi-text">
                            Tus solicitudes se enviaron correctamente a los vendedores.
                            Ahora puedes consultar su estado.
                        </p>

                        <div class="mx-auto mt-4 max-w-xs rounded-xl border border-kubi-border-strong bg-kubi-sky-soft px-3 py-2.5">
                            <div class="flex items-center justify-center gap-1.5 text-kubi-text">
                                <svg class="h-3.5 w-3.5 shrink-0 animate-bounce"
                                     style="width: 14px; height: 14px;"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M12 19V5m-7 7 7-7 7 7"/>
                                </svg>

                                <span class="text-sm font-black text-kubi-text">
                                    ¡Revisa Mis pedidos!
                                </span>
                            </div>

                            <p class="mt-1 text-[11px] leading-4 text-kubi-text">
                                Ahí podrás consultar las solicitudes y las respuestas de los vendedores.
                            </p>
                        </div>

                        <button type="button"
                                wire:click="$set('modal', null)"
                                class="mt-5 w-full rounded-xl border border-kubi-border-strong bg-kubi-surface px-5 py-2.5 text-sm font-bold text-kubi-text transition hover:bg-kubi-sky-soft">
                            Entendido
                        </button>

                    @elseif ($modal === 'confirmar-vaciado')

                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-kubi-danger-soft"
                             style="width: 64px; height: 64px;">
                            <svg class="h-8 w-8 text-kubi-text"
                                 style="width: 32px; height: 32px;"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                      d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3"/>
                            </svg>
                        </div>

                        <h2 class="mt-4 text-xl font-black text-kubi-text">
                            ¿Vaciar carrito?
                        </h2>

                        <p class="mt-2 text-sm leading-6 text-kubi-text">
                            Se eliminarán todos los productos que tienes agregados.
                            Esta acción no se puede deshacer.
                        </p>

                        <div class="mt-6 grid grid-cols-2 gap-3">

                            {{-- Rechazar vaciado --}}
                            <button type="button"
                                    wire:click="$set('modal', null)"
                                    class="rounded-xl border border-kubi-border-strong bg-kubi-surface px-4 py-2.5 text-sm font-bold text-kubi-text transition hover:bg-kubi-sky-soft">
                                Rechazar
                            </button>

                            {{-- Aceptar vaciado --}}
                            <button type="button"
                                    wire:click="confirmarVaciado"
                                    wire:loading.attr="disabled"
                                    wire:target="confirmarVaciado"
                                    class="rounded-xl border border-kubi-border-strong bg-kubi-surface px-4 py-2.5 text-sm font-bold text-kubi-text transition hover:bg-kubi-sky-soft disabled:opacity-50">
                                <span wire:loading.remove wire:target="confirmarVaciado">
                                    Aceptar
                                </span>
                                <span wire:loading wire:target="confirmarVaciado">
                                    Vaciando...
                                </span>
                            </button>

                        </div>

                    @elseif ($modal === 'carrito-vaciado')

                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-kubi-success-soft"
                             style="width: 64px; height: 64px;">
                            <svg class="h-9 w-9 text-kubi-text"
                                 style="width: 36px; height: 36px;"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                      d="m5 12 4 4L19 6"/>
                            </svg>
                        </div>

                        <h2 class="mt-4 text-xl font-black text-kubi-text">
                            Carrito vacío
                        </h2>

                        <p class="mt-2 text-sm leading-6 text-kubi-text">
                            Se eliminaron todos los productos de tu carrito correctamente.
                        </p>

                        <button type="button"
                                wire:click="$set('modal', null)"
                                class="mt-6 w-full rounded-xl border border-kubi-border-strong bg-kubi-surface px-5 py-2.5 text-sm font-bold text-kubi-text transition hover:bg-kubi-sky-soft">
                            Aceptar
                        </button>

                    @endif

                </div>
            </div>

        @endif

    </main>

    {{-- Pie de página --}}
    <footer class="mt-16 border-t border-kubi-border bg-kubi-surface">
        <div class="mx-auto max-w-7xl px-4 py-8 text-center sm:px-6 lg:px-8">
            <p class="text-sm font-bold text-kubi-text">
                //KUBI\\ · TecnoMercado
            </p>

            <p class="mt-2 text-xs text-kubi-text">
                Encuentra productos y conecta con vendedores.
            </p>
        </div>
    </footer>

</div>

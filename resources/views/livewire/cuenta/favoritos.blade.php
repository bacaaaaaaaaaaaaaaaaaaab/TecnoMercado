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
                           class="rounded-lg border border-kubi-border-strong px-5 py-3 text-sm font-medium hover:bg-kubi-surface-soft">
                            Mi cuenta
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="rounded-lg border border-kubi-border-strong px-5 py-3 text-sm font-medium hover:bg-kubi-surface-soft">
                            Iniciar sesiÃƒÂ³n
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        {{-- SEGUNDA BARRA DE NAVEGACIÃƒâ€œN --}}
        <nav class="border-b border-kubi-border bg-kubi-surface">
            <div class="mx-auto flex max-w-7xl items-center justify-center gap-12 overflow-x-auto px-4 py-3 text-sm font-medium whitespace-nowrap">

                {{-- SELECTOR DE CATEGORÃƒÂAS --}}
                <form action="{{ route('home') }}" method="GET" class="shrink-0">
                    <select
                        name="categoriaSeleccionada"
                        onchange="this.form.submit()"
                        class="rounded-lg border border-kubi-border-strong bg-kubi-surface px-3 py-2 text-sm font-medium outline-none transition focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
                    >
                        <option value="">Categorias</option>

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

                {{-- ENLACES DE NAVEGACIÃƒâ€œN --}}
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


    {{-- CONTENIDO --}}
    <main class="mx-auto max-w-7xl px-4 py-6">

        {{-- TÃƒÂTULO --}}
        <header class="mb-6">
            <h1 class="text-2xl font-bold">
                Mis favoritos
            </h1>

            <p class="mt-1 text-sm text-kubi-muted">
                Productos que has guardado para consultar despues.
            </p>
        </header>

        {{-- MENSAJES --}}
        @if (session()->has('favoritos_mensaje'))
            <div class="mb-5 rounded-lg border border-kubi-success bg-kubi-success-soft px-4 py-3 text-sm font-medium text-kubi-success">
                {{ session('favoritos_mensaje') }}
            </div>
        @endif

        @error('carrito')
        <div class="mb-5 rounded-lg border border-kubi-danger bg-kubi-danger-soft px-4 py-3 text-sm text-kubi-danger">
            {{ $message }}
        </div>
        @enderror

        {{-- LISTA DE FAVORITOS ESTILO CARRITO --}}
        <section id="favoritos" class="min-w-0">

            <div wire:loading.class="opacity-50"
                 class="transition-opacity">

                @if ($this->favoritos->isNotEmpty())

                    <div class="overflow-hidden rounded-2xl border border-kubi-border bg-kubi-surface divide-y divide-kubi-border">

                        @foreach ($this->favoritos as $producto)

                            <article
                                wire:key="favorito-{{ $producto->id_producto }}"
                                class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between"
                            >

                                {{-- IZQUIERDA: CONTENEDOR FIJO DE IMAGEN + DATOS --}}
                                <div class="flex min-w-0 flex-1 items-center gap-4">

                                    {{-- CONTENEDOR FIJO 80x80px (NO SE ESTIRA NI SE DESBORDA) --}}
                                    <a
                                        href="{{ route('productos.detalle', [
                                            'id_producto' => $producto->id_producto
                                        ]) }}"
                                        style="width: 80px; height: 80px; min-width: 80px; max-width: 80px; max-height: 80px;"
                                        class="flex shrink-0 items-center justify-center overflow-hidden rounded-xl border border-kubi-border bg-kubi-surface-soft p-1.5"
                                    >
                                        @if ($producto->imagen_principal)
                                            <img
                                                src="{{ \Illuminate\Support\Facades\Storage::url($producto->imagen_principal) }}"
                                                alt="{{ $producto->nombre }}"
                                                loading="lazy"
                                                style="width: 100%; height: 100%; max-width: 100%; max-height: 100%; object-fit: contain;"
                                            >
                                        @else
                                            <span class="text-center text-[11px] text-kubi-text-light">
                                                Sin imagen
                                            </span>
                                        @endif
                                    </a>

                                    {{-- INFORMACIÃƒâ€œN DEL PRODUCTO --}}
                                    <div class="min-w-0 flex-1">
                                        <a
                                            href="{{ route('productos.detalle', [
                                                'id_producto' => $producto->id_producto
                                            ]) }}"
                                            class="line-clamp-1 text-base font-bold text-kubi-text hover:underline"
                                        >
                                            {{ $producto->nombre }}
                                        </a>

                                        <p class="mt-0.5 text-xs text-kubi-muted">
                                            {{ $producto->categoria?->nombre ?? 'General' }}
                                            Ã‚· Vendedor: {{ $producto->vendedor?->nombre_comercial ?? 'Vendedor' }}
                                        </p>

                                        <p class="mt-0.5 text-xs text-kubi-muted">
                                            Disponibles:
                                            {{ max(
                                                0,
                                                (int) ($producto->inventario?->stock_fisico ?? 0)
                                                - (int) ($producto->inventario?->stock_reservado ?? 0)
                                            ) }}
                                        </p>

                                        {{-- ELIMINAR DE FAVORITOS --}}
                                        <button
                                            type="button"
                                            wire:click="eliminarFavorito({{ $producto->id_producto }})"
                                            wire:loading.attr="disabled"
                                            wire:target="eliminarFavorito({{ $producto->id_producto }})"
                                            class="mt-1.5 inline-block text-xs font-bold text-kubi-text hover:text-kubi-danger hover:underline disabled:opacity-50"
                                        >
                                            Eliminar
                                        </button>
                                    </div>

                                </div>

                                {{-- DERECHA: BOTONES + PRECIO AL FINAL --}}
                                <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 sm:justify-end">

                                    <div class="flex items-center gap-2">
                                        {{-- CONSULTAR PRODUCTO --}}
                                        <a
                                            href="{{ route('productos.detalle', [
                                                'id_producto' => $producto->id_producto
                                            ]) }}"
                                            class="rounded-lg border border-kubi-border-strong px-3 py-2 text-xs font-semibold text-kubi-text hover:bg-kubi-surface-soft"
                                        >
                                            Consultar
                                        </a>

                                        {{-- AGREGAR AL CARRITO --}}
                                        <button
                                            type="button"
                                            wire:click="agregarAlCarrito({{ $producto->id_producto }})"
                                            wire:loading.attr="disabled"
                                            wire:target="agregarAlCarrito({{ $producto->id_producto }})"
                                            class="rounded-lg bg-kubi-navy px-3.5 py-2 text-xs font-semibold text-kubi-surface hover:bg-kubi-blue disabled:opacity-50"
                                        >
                                            <span wire:loading.remove
                                                  wire:target="agregarAlCarrito({{ $producto->id_producto }})">
                                                Agregar al carrito
                                            </span>

                                            <span wire:loading
                                                  wire:target="agregarAlCarrito({{ $producto->id_producto }})">
                                                Agregando...
                                            </span>
                                        </button>
                                    </div>

                                    {{-- PRECIO --}}
                                    <p class="min-w-28 text-right text-lg font-bold text-kubi-text">
                                        ${{ number_format((float) $producto->precio, 2) }}
                                    </p>

                                </div>

                            </article>

                        @endforeach

                    </div>

                @else

                    <section class="rounded-xl border border-kubi-border bg-kubi-surface px-6 py-16 text-center">

                        <p class="text-3xl">♡</p>

                        <p class="mt-3 text-lg font-semibold">
                            Todavia no tienes productos favoritos
                        </p>

                        <p class="mt-2 text-sm text-kubi-muted">
                            Explora el catalogo y guarda los productos que te interesen.
                        </p>

                        <a
                            href="{{ route('home') }}"
                            class="mt-5 inline-block rounded-lg border border-kubi-border-strong px-5 py-2 text-sm font-medium hover:bg-kubi-surface-soft"
                        >
                            Explorar productos
                        </a>

                    </section>

                @endif

            </div>
        </section>

    </main>

    {{-- PIE DE PÁGINA --}}
    <footer class="mt-12 border-t border-kubi-border bg-kubi-surface">
        <div class="mx-auto max-w-7xl px-4 py-6 text-center">
            <p class="font-bold">//KUBI\\</p>

            <p class="mt-1 text-xs text-kubi-muted">
                © {{ date('Y') }} KUBI. Todos los derechos reservados.
            </p>
        </div>
    </footer>
</div>

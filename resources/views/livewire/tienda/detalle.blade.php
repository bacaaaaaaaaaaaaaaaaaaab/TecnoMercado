<div class="min-h-screen bg-kubi-background text-kubi-text">

    @php
        $imagenes = collect([
            $producto->imagen_principal,
            $producto->imagen_2,
            $producto->imagen_3,
            $producto->imagen_4,
            $producto->imagen_5,
            $producto->imagen_6,
            $producto->imagen_7,
        ])
            ->filter(fn ($imagen) => filled($imagen))
            ->map(fn ($imagen) => \Illuminate\Support\Facades\Storage::disk('public')->url($imagen))
            ->values();

        $stockDisponible = max(
            0,
            (int) ($producto->inventario?->stock_fisico ?? 0)
            - (int) ($producto->inventario?->stock_reservado ?? 0)
        );
    @endphp

    {{-- ENCABEZADO PRINCIPAL --}}
    <header class="border-b border-kubi-border bg-kubi-surface">
        <div class="mx-auto flex max-w-7xl flex-col items-center gap-4 px-4 py-4 sm:flex-row">

            <a href="{{ route('home') }}"
               class="shrink-0 text-3xl font-bold tracking-tight text-kubi-navy">
                //KUBI\\
            </a>

            <form action="{{ route('home') }}" method="GET" class="w-full flex-1 sm:px-8">
                <label for="busqueda" class="sr-only">
                    Buscar productos
                </label>

                <input
                    id="busqueda"
                    name="busqueda"
                    type="search"
                    value="{{ request('busqueda') }}"
                    placeholder="Buscar productos..."
                    class="w-full rounded-lg border border-kubi-border bg-kubi-surface-soft px-4 py-3 text-sm text-kubi-text outline-none transition placeholder:text-kubi-muted focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
                >
            </form>

            <div class="shrink-0">
                @auth
                    <a href="{{ route('cuenta.perfil') }}"
                       class="inline-flex items-center rounded-lg border border-kubi-border px-5 py-3 text-sm font-medium text-kubi-navy transition hover:border-kubi-blue hover:bg-kubi-sky-soft">
                        Mi cuenta
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center rounded-lg border border-kubi-border px-5 py-3 text-sm font-medium text-kubi-navy transition hover:border-kubi-blue hover:bg-kubi-sky-soft">
                        Iniciar sesión
                    </a>
                @endauth
            </div>

        </div>
    </header>

    {{-- SEGUNDA BARRA DE NAVEGACIÓN --}}
    <nav class="border-b border-kubi-border bg-kubi-surface">
        <div class="mx-auto flex max-w-7xl items-center justify-center gap-8 overflow-x-auto px-4 py-3 text-sm font-medium whitespace-nowrap">

            <div class="shrink-0">
                <select
                    id="categoria"
                    onchange="if (this.value) window.location.href = '{{ route('home') }}?categoria=' + this.value"
                    class="rounded-lg border border-kubi-border bg-kubi-surface px-3 py-2 text-sm font-medium text-kubi-text outline-none transition focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
                >
                    <option value="">Categorías</option>

                    @foreach (\App\Models\Categoria::query()->where('activa', true)->orderBy('id_categoria')->get() as $categoria)
                        <option
                            value="{{ $categoria->id_categoria }}"
                            @selected($producto->id_categoria === $categoria->id_categoria)
                        >
                            {{ $categoria->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <a href="{{ route('home') }}" class="shrink-0 text-kubi-navy transition hover:text-kubi-blue">
                Inicio
            </a>

            <a href="{{ route('carrito.index') }}" class="shrink-0 text-kubi-navy transition hover:text-kubi-blue">
                Carrito
            </a>

            @auth
                <a href="{{ route('cuenta.notificaciones') }}" class="shrink-0 text-kubi-navy transition hover:text-kubi-blue">
                    Notificaciones
                </a>

                <a href="{{ route('cuenta.favoritos') }}" class="shrink-0 text-kubi-navy transition hover:text-kubi-blue">
                    Favoritos
                </a>

                <a href="{{ route('cuenta.pedidos') }}" class="shrink-0 text-kubi-navy transition hover:text-kubi-blue">
                    Mis pedidos
                </a>
            @endauth

        </div>
    </nav>

    {{-- CONTENIDO PRINCIPAL --}}
    <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:py-8">

        {{-- MIGAS DE PAN --}}
        <nav aria-label="Navegación" class="mb-6 flex flex-wrap items-center gap-2 text-sm">

            <a href="{{ route('home') }}"
               class="font-medium text-kubi-muted transition hover:text-kubi-blue">
                Inicio
            </a>

            <span class="text-kubi-text-light">/</span>

            <span class="text-kubi-muted">
                {{ $producto->categoria?->nombre ?? 'General' }}
            </span>

            <span class="text-kubi-text-light">/</span>

            <span class="font-semibold text-kubi-navy">
                {{ $producto->nombre }}
            </span>

        </nav>

        {{-- TARJETA PRINCIPAL --}}
        <section class="grid grid-cols-1 gap-8 rounded-2xl border border-kubi-border bg-kubi-surface p-5 shadow-sm sm:p-8 lg:grid-cols-12">

            {{-- GALERÍA DE IMÁGENES --}}
            <section
                aria-label="Galería de imágenes"
                class="min-w-0 lg:col-span-7"
                x-data="{
                    indiceActual: 0,
                    total: {{ $imagenes->count() }},

                    seleccionar(indice) {
                        this.indiceActual = indice;
                    },

                    anterior() {
                        if (this.total > 1) {
                            this.seleccionar((this.indiceActual - 1 + this.total) % this.total);
                        }
                    },

                    siguiente() {
                        if (this.total > 1) {
                            this.seleccionar((this.indiceActual + 1) % this.total);
                        }
                    },
                }"
            >
                <div class="flex flex-col-reverse gap-4 sm:flex-row sm:items-start">

                    {{-- MINIATURAS --}}
                    @if ($imagenes->count() > 1)
                        <div class="flex shrink-0 gap-2 overflow-x-auto pb-1 sm:h-[460px] sm:flex-col sm:overflow-y-auto sm:overflow-x-hidden sm:pb-0 sm:pr-1">
                            @foreach ($imagenes as $imagen)
                                <button
                                    type="button"
                                    wire:key="imagen-producto-{{ $loop->index }}"
                                    @click="seleccionar({{ $loop->index }})"
                                    @mouseenter="seleccionar({{ $loop->index }})"
                                    :class="indiceActual === {{ $loop->index }}
                                        ? 'border-kubi-blue ring-2 ring-kubi-sky'
                                        : 'border-kubi-border hover:border-kubi-blue'"
                                    aria-label="Ver imagen {{ $loop->iteration }}"
                                    class="relative flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border-2 bg-kubi-surface transition"
                                >
                                    <img
                                        src="{{ $imagen }}"
                                        alt="Miniatura {{ $loop->iteration }}"
                                        class="h-full w-full object-contain p-1"
                                    >
                                </button>
                            @endforeach
                        </div>
                    @endif

                    {{-- IMAGEN PRINCIPAL --}}
                    <div class="min-w-0 flex-1">
                        <div class="relative h-[340px] w-full overflow-hidden rounded-xl border border-kubi-border bg-kubi-surface-soft sm:h-[460px]">

                            @forelse ($imagenes as $imagen)
                                <figure
                                    x-show="indiceActual === {{ $loop->index }}"
                                    x-cloak
                                    class="absolute inset-0 flex h-full w-full items-center justify-center"
                                >
                                    <img
                                        src="{{ $imagen }}"
                                        alt="{{ $producto->nombre }} - Imagen {{ $loop->iteration }}"
                                        class="block h-full w-full object-contain p-4"
                                        loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                    >

                                    <div class="hidden h-full w-full flex-col items-center justify-center gap-2 text-center text-kubi-muted">
                                        <span class="text-4xl">▧</span>
                                        <p class="text-sm font-medium">No se pudo cargar esta imagen.</p>
                                    </div>
                                </figure>
                            @empty
                                <div class="absolute inset-0 flex flex-col items-center justify-center gap-3 p-4 text-center text-kubi-muted">
                                    <span class="text-5xl">▧</span>
                                    <p class="text-sm font-medium">
                                        Este producto todavía no tiene imágenes.
                                    </p>
                                </div>
                            @endforelse

                            {{-- FLECHAS --}}
                            @if ($imagenes->count() > 1)
                                <button
                                    type="button"
                                    @click="anterior()"
                                    aria-label="Imagen anterior"
                                    class="absolute left-3 top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-kubi-border bg-kubi-surface text-xl font-bold text-kubi-navy shadow-md transition hover:bg-kubi-sky-soft"
                                >
                                    ‹
                                </button>

                                <button
                                    type="button"
                                    @click="siguiente()"
                                    aria-label="Imagen siguiente"
                                    class="absolute right-3 top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-kubi-border bg-kubi-surface text-xl font-bold text-kubi-navy shadow-md transition hover:bg-kubi-sky-soft"
                                >
                                    ›
                                </button>
                            @endif

                        </div>

                        {{-- CONTADOR --}}
                        @if ($imagenes->isNotEmpty())
                            <p class="mt-2 text-right text-xs text-kubi-muted">
                                <span x-text="indiceActual + 1"></span> / {{ $imagenes->count() }}
                            </p>
                        @endif
                    </div>

                </div>
            </section>

            {{-- INFORMACIÓN DEL PRODUCTO --}}
            <section aria-label="Información del producto" class="flex min-w-0 flex-col justify-between lg:col-span-5">

                <div>

                    <span class="inline-flex rounded-full bg-kubi-sky-soft px-3 py-1 text-xs font-bold text-kubi-navy">
                        {{ $producto->categoria?->nombre ?? 'General' }}
                    </span>

                    <h1 class="mt-4 text-2xl font-extrabold leading-tight text-kubi-navy sm:text-3xl">
                        {{ $producto->nombre }}
                    </h1>

                    {{-- PRECIO --}}
                    <div class="mt-6 border-b border-kubi-border pb-6">

                        <p class="text-sm font-medium text-kubi-muted">
                            Precio
                        </p>

                        <p class="mt-1 text-4xl font-extrabold tracking-tight text-kubi-blue">
                            ${{ number_format((float) $producto->precio, 2) }}

                            <span class="text-base font-semibold text-kubi-muted">
                                MXN
                            </span>
                        </p>

                    </div>

                    {{-- DISPONIBILIDAD --}}
                    <div class="mt-6">

                        @if ($stockDisponible > 0)

                            <p class="inline-flex items-center gap-2 rounded-full bg-kubi-success-soft px-3 py-2 text-sm font-semibold text-kubi-success">
                                <span class="h-2 w-2 rounded-full bg-kubi-success"></span>
                                Producto disponible
                            </p>

                            <p class="mt-2 text-sm text-kubi-muted">
                                {{ $stockDisponible }}
                                {{ $stockDisponible === 1 ? 'unidad disponible' : 'unidades disponibles' }}
                            </p>

                        @else

                            <p class="inline-flex items-center gap-2 rounded-full bg-kubi-danger-soft px-3 py-2 text-sm font-semibold text-kubi-danger">
                                <span class="h-2 w-2 rounded-full bg-kubi-danger"></span>
                                Producto agotado
                            </p>

                            <p class="mt-2 text-sm text-kubi-muted">
                                Actualmente no hay existencias disponibles.
                            </p>

                        @endif

                    </div>

                    {{-- BOTONES DE COMPRA --}}
                    @if ($stockDisponible > 0)
                        <div class="mt-6 flex flex-col gap-3 sm:flex-row">

                            <button
                                type="button"
                                wire:click="agregarAlCarrito"
                                wire:loading.attr="disabled"
                                wire:target="agregarAlCarrito"
                                class="flex-1 rounded-xl bg-kubi-blue px-6 py-3 font-semibold text-white transition hover:bg-kubi-navy disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <span wire:loading.remove wire:target="agregarAlCarrito">
                                    Agregar al carrito
                                </span>

                                <span wire:loading wire:target="agregarAlCarrito">
                                    Agregando...
                                </span>
                            </button>

                            <button
                                type="button"
                                wire:click="comprarAhora"
                                wire:loading.attr="disabled"
                                wire:target="comprarAhora"
                                class="flex-1 rounded-xl border border-kubi-blue bg-kubi-surface px-6 py-3 font-semibold text-kubi-blue transition hover:bg-kubi-sky-soft disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <span wire:loading.remove wire:target="comprarAhora">
                                    Comprar ahora
                                </span>

                                <span wire:loading wire:target="comprarAhora">
                                    Procesando...
                                </span>
                            </button>

                        </div>
                    @endif

                    {{-- FAVORITOS --}}
                    <button
                        type="button"
                        wire:click="toggleFavorito"
                        wire:loading.attr="disabled"
                        wire:target="toggleFavorito"
                        class="mt-3 flex w-full items-center justify-center gap-2 rounded-lg border border-kubi-border px-5 py-3 font-semibold text-kubi-navy transition hover:bg-kubi-sky-soft disabled:opacity-50"
                    >
                        @if ($esFavorito)
                            <span class="text-xl text-kubi-danger">♥</span>
                            <span>Eliminar de favoritos</span>
                        @else
                            <span class="text-xl text-kubi-blue">♡</span>
                            <span>Agregar a favoritos</span>
                        @endif
                    </button>

                    @if (session()->has('favorito_mensaje'))
                        <p class="mt-2 text-center text-sm text-kubi-success">
                            {{ session('favorito_mensaje') }}
                        </p>
                    @endif

                    {{-- DESCRIPCIÓN --}}
                    <section class="mt-7">

                        <h2 class="text-base font-bold text-kubi-navy">
                            Acerca de este producto
                        </h2>

                        <p class="mt-3 whitespace-pre-line text-sm leading-7 text-kubi-muted">
                            {{ $producto->descripcion ?: 'Este producto no cuenta con una descripción.' }}
                        </p>

                    </section>

                </div>

                {{-- INFORMACIÓN DEL VENDEDOR --}}
                <section class="mt-8 rounded-xl border border-kubi-border bg-kubi-surface-soft p-4">

                    <h2 class="mb-4 text-sm font-bold text-kubi-navy">
                        Información del vendedor
                    </h2>

                    <div class="flex items-center gap-3">

                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-kubi-sky text-lg font-bold text-kubi-navy">
                            {{ mb_strtoupper(mb_substr($producto->vendedor?->nombre_comercial ?? 'V', 0, 1)) }}
                        </span>

                        <div class="min-w-0">

                            <p class="truncate text-sm font-bold text-kubi-navy">
                                {{ $producto->vendedor?->nombre_comercial ?? 'Vendedor' }}
                            </p>

                            <p class="mt-1 text-xs text-kubi-muted">
                                Contáctate por teléfono o correo para coordinar la hora de entrega.
                            </p>

                            @if ($producto->vendedor?->usuario?->correo)
                                <p class="mt-2 text-xs text-kubi-muted">
                                    Correo:
                                    {{ $producto->vendedor->usuario->correo }}
                                </p>
                            @endif

                            @if ($producto->vendedor?->telefono_contacto)
                                <p class="mt-1 text-xs text-kubi-muted">
                                    Teléfono:
                                    {{ $producto->vendedor->telefono_contacto }}
                                </p>
                            @endif

                            @if ($producto->vendedor?->punto_entrega)
                                <p class="mt-2 text-xs text-kubi-muted">
                                    <span class="font-semibold text-kubi-navy">Punto de entrega:</span>
                                    {{ $producto->vendedor->punto_entrega }}
                                </p>
                            @endif

                        </div>

                    </div>

                </section>

                {{-- REGRESAR AL CATÁLOGO --}}
                <div class="mt-6">

                    <a href="{{ route('home') }}"
                       class="block w-full rounded-xl border border-kubi-border px-5 py-3 text-center text-sm font-bold text-kubi-navy transition hover:bg-kubi-sky-soft">
                        Seguir explorando productos
                    </a>

                </div>

            </section>

        </section>

        {{-- INFORMACIÓN ADICIONAL --}}
        <section class="mt-6 rounded-2xl border border-kubi-border bg-kubi-surface p-5 shadow-sm sm:p-8">

            <header class="border-b border-kubi-border pb-4">

                <h2 class="text-lg font-extrabold text-kubi-navy">
                    Descripción del producto
                </h2>

                <p class="mt-1 text-sm text-kubi-muted">
                    Información proporcionada por el vendedor.
                </p>

            </header>

            <div class="mt-5">

                <p class="whitespace-pre-line text-sm leading-8 text-kubi-muted">
                    {{ $producto->descripcion ?: 'Este producto no cuenta con una descripción.' }}
                </p>

            </div>

        </section>

    </main>

    {{-- PIE DE PÁGINA --}}
    <footer class="mt-12 border-t border-kubi-border bg-kubi-surface">

        <div class="mx-auto max-w-7xl px-4 py-6 text-center">

            <p class="text-lg font-extrabold text-kubi-navy">
                //KUBI\\
            </p>

            <p class="mt-1 text-xs text-kubi-muted">
                © {{ date('Y') }} KUBI. Todos los derechos reservados.
            </p>

        </div>

    </footer>

</div>

<div class="min-h-screen bg-kubi-background text-kubi-text">

    {{-- ENCABEZADO PRINCIPAL --}}
    <header class="border-b border-kubi-border bg-kubi-surface">
        <div class="mx-auto flex max-w-7xl flex-col items-center gap-4 px-4 py-4 sm:flex-row">

            <a href="{{ route('home') }}"
               class="shrink-0 text-3xl font-bold tracking-tight text-kubi-navy">
                //KUBI\\
            </a>

            <search class="w-full flex-1 sm:px-8">
                <label for="busqueda" class="sr-only">
                    Buscar productos
                </label>

                <input
                    id="busqueda"
                    type="search"
                    wire:model.live.debounce.350ms="busqueda"
                    placeholder="Buscar productos..."
                    class="w-full rounded-lg border border-kubi-border-strong bg-kubi-surface-soft px-4 py-3 text-sm text-kubi-text outline-none transition placeholder:text-kubi-text-light focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
                >
            </search>

            <div class="shrink-0">
                @auth
                    <a href="{{ route('cuenta.perfil') }}"
                       class="rounded-lg border border-kubi-border-strong px-5 py-3 text-sm font-medium text-kubi-navy transition hover:bg-kubi-sky-soft">
                        Mi cuenta
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="rounded-lg border border-kubi-border-strong px-5 py-3 text-sm font-medium text-kubi-navy transition hover:bg-kubi-sky-soft">
                        Iniciar sesión
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- SEGUNDA BARRA DE NAVEGACIÓN --}}
    <nav class="border-b border-kubi-border bg-kubi-surface">
        <div class="mx-auto flex max-w-7xl items-center justify-center gap-8 overflow-x-auto px-4 py-3 text-sm font-medium whitespace-nowrap">

            {{-- CATEGORÍAS --}}
            <div class="shrink-0">
                <select
                    id="categoria"
                    wire:model.live="categoriaSeleccionada"
                    class="rounded-lg border border-kubi-border-strong bg-kubi-surface px-3 py-2 text-sm font-medium text-kubi-text outline-none transition focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
                >
                    <option value="">Categorías</option>

                    @foreach ($this->categorias as $categoria)
                        <option value="{{ $categoria->id_categoria }}">
                            {{ $categoria->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <a href="{{ route('home') }}"
               class="shrink-0 text-kubi-navy transition hover:text-kubi-blue">
                Inicio
            </a>

            <a href="{{ route('carrito.index') }}"
               class="shrink-0 text-kubi-navy transition hover:text-kubi-blue">
                Carrito
            </a>

            @auth
                <a href="{{ route('cuenta.notificaciones') }}"
                   class="shrink-0 text-kubi-navy transition hover:text-kubi-blue">
                    Notificaciones
                </a>

                <a href="{{ route('cuenta.favoritos') }}"
                   class="shrink-0 text-kubi-navy transition hover:text-kubi-blue">
                    Favoritos
                </a>

                <a href="{{ route('cuenta.pedidos') }}"
                   class="shrink-0 text-kubi-navy transition hover:text-kubi-blue">
                    Mis pedidos
                </a>
            @endauth

        </div>
    </nav>

    {{-- CONTENIDO --}}
    <main class="mx-auto max-w-7xl px-4 py-6">

        <section id="productos" class="min-w-0">

            <div wire:loading.class="opacity-50"
                 class="transition-opacity">

                {{-- CUADRÍCULA DE PRODUCTOS --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">

                    @forelse ($this->productos as $producto)

                        <article
                            wire:key="producto-{{ $producto->id_producto }}"
                            class="flex min-w-0 flex-col overflow-hidden rounded-xl border border-kubi-border bg-kubi-surface shadow-sm transition hover:shadow-md"
                        >

                            {{-- IMAGEN DEL PRODUCTO --}}
                            <a
                                href="{{ route('productos.detalle', [
                                    'id_producto' => $producto->id_producto
                                ]) }}"
                                class="flex aspect-[4/3] w-full items-center justify-center overflow-hidden bg-kubi-surface-soft p-2"
                            >
                                @if ($producto->imagen_principal)
                                    <img
                                        src="{{ \Illuminate\Support\Facades\Storage::url($producto->imagen_principal) }}"
                                        alt="{{ $producto->nombre }}"
                                        loading="lazy"
                                        class="h-full w-full object-contain"
                                    >
                                @else
                                    <span class="text-sm text-kubi-text-light">
                                        Sin imagen disponible
                                    </span>
                                @endif
                            </a>

                            {{-- INFORMACIÓN DEL PRODUCTO --}}
                            <section class="flex flex-1 flex-col gap-2 p-3">

                                <h2 class="line-clamp-2 min-h-10 text-sm font-medium text-kubi-text">
                                    {{ $producto->nombre }}
                                </h2>

                                <p class="text-lg font-semibold text-kubi-navy">
                                    ${{ number_format((float) $producto->precio, 2) }}

                                    <span class="text-xs font-normal text-kubi-muted">
                                        MXN
                                    </span>
                                </p>

                                <p class="text-xs text-kubi-muted">
                                    {{ $producto->categoria?->nombre ?? 'General' }}
                                </p>

                                <p class="truncate text-xs text-kubi-muted">
                                    Vendedor:
                                    {{ $producto->vendedor?->nombre_comercial ?? 'Vendedor' }}
                                </p>

                                @if ($producto->vendedor?->punto_entrega)
                                    <p class="line-clamp-2 text-xs text-kubi-muted">
                                        Punto de entrega:
                                        {{ $producto->vendedor->punto_entrega }}
                                    </p>
                                @endif

                                <p class="text-xs text-kubi-muted">
                                    Existencias:
                                    {{ max(
                                        0,
                                        (int) ($producto->inventario?->stock_fisico ?? 0)
                                        - (int) ($producto->inventario?->stock_reservado ?? 0)
                                    ) }}
                                </p>

                                <a
                                    href="{{ route('productos.detalle', [
                                        'id_producto' => $producto->id_producto
                                    ]) }}"
                                    class="mt-auto block rounded-lg bg-kubi-blue px-3 py-2 text-center text-sm font-semibold text-white transition hover:bg-kubi-navy"
                                >
                                    Consultar producto
                                </a>

                            </section>
                        </article>

                    @empty

                        <section class="col-span-full rounded-xl border border-kubi-border bg-kubi-surface px-6 py-16 text-center">

                            <h2 class="text-lg font-semibold text-kubi-navy">
                                No se encontraron productos
                            </h2>

                            <p class="mt-2 text-sm text-kubi-muted">
                                Intenta cambiar la búsqueda o seleccionar otra categoría.
                            </p>

                            @if ($categoriaSeleccionada !== null || trim($busqueda) !== '')
                                <button
                                    type="button"
                                    wire:click="seleccionarCategoria(null)"
                                    class="mt-4 rounded-lg border border-kubi-border-strong px-4 py-2 text-sm font-medium text-kubi-navy transition hover:bg-kubi-sky-soft"
                                >
                                    Mostrar todos los productos
                                </button>
                            @endif

                        </section>

                    @endforelse

                </div>
            </div>

            {{-- PAGINACIÓN --}}
            <div class="mt-6">
                {{ $this->productos->links() }}
            </div>

        </section>
    </main>

    {{-- PIE DE PÁGINA --}}
    <footer class="mt-12 border-t border-kubi-border bg-kubi-surface">
        <div class="mx-auto max-w-7xl px-4 py-6 text-center">

            <p class="font-bold text-kubi-navy">
                //KUBI\\
            </p>

            <p class="mt-1 text-xs text-kubi-muted">
                © {{ date('Y') }} KUBI. Todos los derechos reservados.
            </p>

        </div>
    </footer>

</div>

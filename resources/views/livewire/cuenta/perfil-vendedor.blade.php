<div class="min-h-screen bg-kubi-background">

    {{-- ENCABEZADO GENERAL --}}
    <header>

        <div>
            {{-- ENCABEZADO PRINCIPAL --}}
            <header class="border-b border-kubi-border bg-kubi-surface">
                <div class="mx-auto flex max-w-7xl flex-col items-center gap-4 px-4 py-4 sm:flex-row">

                    <a href="{{ route('home') }}"
                       class="shrink-0 text-3xl font-bold tracking-tight text-kubi-navy">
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
                            class="w-full rounded-lg border border-kubi-border-strong bg-kubi-surface px-4 py-3 text-sm text-kubi-text placeholder:text-kubi-muted outline-none transition focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
                        >
                    </form>

                    <div class="shrink-0">
                        @auth
                            <a href="{{ route('cuenta.perfil') }}"
                               class="rounded-lg border border-kubi-border-strong bg-kubi-surface px-5 py-3 text-sm font-medium text-kubi-navy transition hover:bg-kubi-sky-soft">
                                Mi cuenta
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               class="rounded-lg border border-kubi-border-strong bg-kubi-surface px-5 py-3 text-sm font-medium text-kubi-navy transition hover:bg-kubi-sky-soft">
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
                            class="rounded-lg border border-kubi-border-strong bg-kubi-surface px-3 py-2 text-sm font-medium text-kubi-text outline-none transition focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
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
                    <a href="{{ route('home') }}" class="shrink-0 text-kubi-navy transition hover:text-kubi-blue">
                        Inicio
                    </a>

                    <a href="{{ route('carrito.index') }}"
                       class="shrink-0 text-kubi-navy transition hover:text-kubi-blue">
                        Carrito
                    </a>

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

                </div>
            </nav>
        </div>

        <a href="{{ route('cuenta.perfil') }}"
           class="text-sm font-medium text-kubi-muted transition hover:text-kubi-navy">
            Vista Comprador
        </a>
    </header>

    <main class="mx-auto max-w-7xl space-y-8 px-4 py-8">

        {{-- Encabezado del panel --}}
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-kubi-navy">
                    Panel del Vendedor
                </h1>

                <p class="mt-1 text-kubi-muted">
                    Gestiona tus productos publicados, inventario y métricas de venta.
                </p>

                <p class="mt-2 text-kubi-navy">
                    Bienvenido, {{ $vendedor->nombre_comercial }}.
                </p>
            </div>

            <a href="{{ route('vendedor.productos') }}"
               class="rounded-lg bg-kubi-navy px-4 py-2 font-medium text-white transition hover:bg-kubi-blue">
                + Publicar producto
            </a>
        </header>

        {{-- Resumen de la tienda --}}
        <section>
            <h2 class="mb-4 text-xl font-semibold text-kubi-navy">
                Resumen de tu tienda
            </h2>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                <article class="rounded-xl border border-kubi-border bg-kubi-surface p-5 shadow-sm">
                    <h3 class="text-sm font-medium text-kubi-muted">
                        Productos publicados
                    </h3>

                    <p class="mt-2 text-3xl font-bold text-kubi-navy">
                        {{ $vendedor->productos_publicados_count }}
                    </p>

                    <a href="{{ route('vendedor.productos') }}"
                       class="mt-3 inline-block text-sm font-medium text-kubi-blue hover:underline">
                        Ver productos publicados
                    </a>
                </article>

                <article class="rounded-xl border border-kubi-border bg-kubi-surface p-5 shadow-sm">
                    <h3 class="text-sm font-medium text-kubi-muted">
                        Solicitudes pendientes
                    </h3>

                    <p class="mt-2 text-3xl font-bold text-kubi-navy">
                        {{ $vendedor->solicitudes_pendientes_count }}
                    </p>

                    <a href="{{ route('vendedor.solicitudes') }}"
                       class="mt-3 inline-block text-sm font-medium text-kubi-blue hover:underline">
                        Revisar solicitudes recibidas
                    </a>
                </article>

            </div>
        </section>

        {{-- Estadísticas de ventas --}}
        <section>
            <h2 class="mb-4 text-xl font-semibold text-kubi-navy">
                Estadísticas de ventas
            </h2>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

                <article class="rounded-xl border border-kubi-border bg-kubi-surface p-5 shadow-sm">
                    <p class="text-sm text-kubi-muted">
                        Ventas concretadas
                    </p>

                    <p class="mt-2 text-2xl font-bold text-kubi-navy">
                        {{ $estadisticas['ventas_concretadas'] }}
                    </p>
                </article>

                <article class="rounded-xl border border-kubi-border bg-kubi-surface p-5 shadow-sm">
                    <p class="text-sm text-kubi-muted">
                        Productos vendidos
                    </p>

                    <p class="mt-2 text-2xl font-bold text-kubi-navy">
                        {{ $estadisticas['productos_vendidos'] }}
                    </p>
                </article>

                <article class="rounded-xl border border-kubi-border bg-kubi-surface p-5 shadow-sm">
                    <p class="text-sm text-kubi-muted">
                        Ingresos totales
                    </p>

                    <p class="mt-2 text-2xl font-bold text-kubi-success">
                        ${{ number_format((float) $estadisticas['ingresos_totales'], 2) }}
                    </p>
                </article>

            </div>

            <p class="mt-3 text-sm text-kubi-muted">
                Las ventas e ingresos únicamente consideran productos aceptados
                pertenecientes a pedidos confirmados como entregados.
            </p>
        </section>

        {{-- Publicaciones --}}
        <section class="rounded-xl border border-kubi-border bg-kubi-surface p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-kubi-navy">
                Publicar producto
            </h2>

            <p class="mt-2 text-sm text-kubi-muted">
                Registra un nuevo producto con su información, imágenes y existencias.
            </p>

            <a href="{{ route('vendedor.productos') }}"
               class="mt-4 inline-block rounded-lg border border-kubi-border-strong bg-kubi-surface px-4 py-2 text-sm font-medium text-kubi-navy transition hover:bg-kubi-sky-soft">
                Administrar publicaciones
            </a>
        </section>

        {{-- Punto de entrega --}}
        <section class="rounded-xl border border-kubi-border bg-kubi-surface p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-kubi-navy">
                Punto de entrega
            </h2>

            <p class="mt-2 text-sm text-kubi-muted">
                Escribe libremente dónde podrán encontrarse contigo los compradores.
                Este punto aparecerá en tus publicaciones y se guardará en cada nueva solicitud.
            </p>

            <form wire:submit="guardarPuntoEntrega" class="mt-4 space-y-3">
                <textarea
                    wire:model="puntoEntrega"
                    rows="3"
                    maxlength="2000"
                    placeholder="Ejemplo: Entrada principal del Instituto Tecnológico, junto a la cafetería."
                    class="w-full rounded-lg border border-kubi-border-strong bg-kubi-surface px-4 py-3 text-sm text-kubi-text placeholder:text-kubi-muted outline-none focus:border-kubi-blue focus:ring-2 focus:ring-kubi-sky"
                ></textarea>

                @error('puntoEntrega')
                <p class="text-sm text-kubi-danger">{{ $message }}</p>
                @enderror

                @if (session()->has('punto_entrega_guardado'))
                    <p class="text-sm text-kubi-success">
                        {{ session('punto_entrega_guardado') }}
                    </p>
                @endif

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="guardarPuntoEntrega"
                    class="rounded-lg bg-kubi-navy px-5 py-3 text-sm font-semibold text-white transition hover:bg-kubi-blue disabled:opacity-50"
                >
                    Guardar punto de entrega
                </button>
            </form>
        </section>

        {{-- Información de la tienda --}}
        <section class="rounded-xl border border-kubi-border bg-kubi-surface p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-kubi-navy">
                Información de tu tienda
            </h2>

            <p class="mt-3 text-kubi-muted">
                {{ $vendedor->descripcion ?: 'Aún no has agregado una descripción.' }}
            </p>

            <p class="mt-3 text-sm text-kubi-muted">
                Estado del perfil:
                <span class="font-medium text-kubi-navy">
                    {{ ucfirst($vendedor->estado) }}
                </span>
            </p>
        </section>

    </main>
</div>

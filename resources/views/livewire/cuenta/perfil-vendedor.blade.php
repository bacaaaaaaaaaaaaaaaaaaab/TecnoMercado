<div>
    <header>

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

        <a href="{{ route('cuenta.perfil') }}"
           class="text-sm font-medium text-gray-600 hover:text-gray-900">
            Vista Comprador
        </a>
    </header>

    <main class="mx-auto max-w-7xl space-y-8 px-4 py-8">

        {{-- Encabezado del panel --}}
        <section class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    Panel del Vendedor
                </h1>

                <p class="mt-1 text-gray-600">
                    Gestiona tus productos publicados, inventario y métricas de venta.
                </p>

                <p class="mt-2 text-gray-700">
                    Bienvenido, {{ $vendedor->nombre_comercial }}.
                </p>
            </div>

            <a href="{{ route('vendedor.productos') }}"
               class="rounded-lg bg-gray-900 px-4 py-2 font-medium text-white hover:bg-gray-700">
                + Publicar producto
            </a>
        </section>

        {{-- Resumen de la tienda --}}
        <section>
            <h2 class="mb-4 text-xl font-semibold text-gray-900">
                Resumen de tu tienda
            </h2>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-medium text-gray-500">
                        Productos publicados
                    </h3>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ $vendedor->productos_publicados_count }}
                    </p>

                    <a href="{{ route('vendedor.productos') }}"
                       class="mt-3 inline-block text-sm font-medium text-blue-600 hover:underline">
                        Ver productos publicados
                    </a>
                </article>

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-medium text-gray-500">
                        Solicitudes pendientes
                    </h3>

                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ $vendedor->solicitudes_pendientes_count }}
                    </p>

                    <a href="{{ route('vendedor.solicitudes') }}"
                       class="mt-3 inline-block text-sm font-medium text-blue-600 hover:underline">
                        Revisar solicitudes recibidas
                    </a>
                </article>

            </div>
        </section>

        {{-- Estadísticas de ventas --}}
        <section>
            <h2 class="mb-4 text-xl font-semibold text-gray-900">
                Estadísticas de ventas
            </h2>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">
                        Ventas concretadas
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        {{ $estadisticas['ventas_concretadas'] }}
                    </p>
                </article>

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">
                        Productos vendidos
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        {{ $estadisticas['productos_vendidos'] }}
                    </p>
                </article>

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">
                        Ingresos totales
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        ${{ number_format((float) $estadisticas['ingresos_totales'], 2) }}
                    </p>
                </article>

            </div>

            <p class="mt-3 text-sm text-gray-500">
                Las ventas e ingresos únicamente consideran productos aceptados
                pertenecientes a pedidos confirmados como entregados.
            </p>
        </section>

        {{-- Publicaciones --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">
                Publicar producto
            </h2>

            <p class="mt-2 text-sm text-gray-600">
                Registra un nuevo producto con su información, imágenes y existencias.
            </p>

            <a href="{{ route('vendedor.productos') }}"
               class="mt-4 inline-block rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium hover:bg-gray-50">
                Administrar publicaciones
            </a>
        </section>

        {{-- Información de la tienda --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">
                Información de tu tienda
            </h2>

            <p class="mt-3 text-gray-600">
                {{ $vendedor->descripcion ?: 'Aún no has agregado una descripción.' }}
            </p>

            <p class="mt-3 text-sm text-gray-500">
                Estado del perfil:
                <span class="font-medium text-gray-700">
                    {{ ucfirst($vendedor->estado) }}
                </span>
            </p>
        </section>

    </main>
</div>

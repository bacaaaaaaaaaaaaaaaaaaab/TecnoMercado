<div>
    <header class="flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('home') }}" class="text-xl font-bold">
            KUBI
        </a>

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

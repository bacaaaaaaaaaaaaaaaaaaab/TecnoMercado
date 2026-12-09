<div>

    <div>
        {{-- ENCABEZADO PRINCIPAL --}}
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col items-center gap-4 px-4 py-3 sm:flex-row">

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
                        class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                    >
                </form>

                <div class="shrink-0">
                    @auth
                        <a href="{{ route('cuenta.perfil') }}"
                           class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-medium hover:bg-slate-100">
                            Mi cuenta
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-medium hover:bg-slate-100">
                            Iniciar sesión
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        {{-- SEGUNDA BARRA DE NAVEGACIÓN --}}
        <nav class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-center gap-12 overflow-x-auto px-4 py-2.5 text-sm font-medium whitespace-nowrap">

                {{-- SELECTOR DE CATEGORÍAS --}}
                <form action="{{ route('home') }}" method="GET" class="shrink-0">
                    <select
                        name="categoriaSeleccionada"
                        onchange="this.form.submit()"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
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


    {{-- CONTENIDO DEL PERFIL --}}
    <main class="min-h-screen bg-slate-50">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">

            {{-- ENCABEZADO DE LA SECCIÓN --}}
            <div class="mb-6 flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                        Mi perfil
                    </h1>

                    <p class="mt-0.5 text-sm text-slate-600">
                        Administra la información de tu cuenta y tus actividades en KUBI.
                    </p>
                </div>

                <a href="{{ route('home') }}"
                   class="inline-flex items-center text-sm font-medium text-slate-600 hover:text-black">
                    ← Volver a KUBI
                </a>
            </div>

            {{-- MENSAJE DE ÉXITO --}}
            @if (session('success'))
                <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-2.5 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            {{-- DISTRIBUCIÓN DEL PERFIL (2 TARJETAS IGUALES LADO A LADO) --}}
            <div class="grid grid-cols-4 gap-4">

                {{-- INFORMACIÓN PERSONAL (MITAD IZQUIERDA) --}}
                <section class="col-span-2 flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white">

                    <div class="flex items-center gap-4 border-b border-slate-200 bg-slate-100 p-5">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-slate-900 text-lg font-bold text-white">
                            {{ $usuario->initials() }}
                        </div>

                        <div>
                            <h2 class="text-lg font-bold text-slate-900">
                                {{ $usuario->name }}
                            </h2>

                            <p class="text-xs text-slate-500">
                                Información de tu cuenta
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col gap-4 p-5">
                        <div class="grid grid-cols-2 gap-4">

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Nombre
                                </p>
                                <p class="mt-1 text-sm font-medium text-slate-900">
                                    {{ $usuario->nombre }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Apellidos
                                </p>
                                <p class="mt-1 text-sm font-medium text-slate-900">
                                    {{ $usuario->apellidos }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Correo electrónico
                                </p>
                                <p class="mt-1 break-all text-sm font-medium text-slate-900">
                                    {{ $usuario->correo }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Estado de la cuenta
                                </p>

                                <span class="mt-1.5 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold
                                    {{ $usuario->activo ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                    {{ $usuario->activo ? 'Activa' : 'Inactiva' }}
                                </span>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Tipo de cuenta
                                </p>

                                <p class="mt-1 text-sm font-medium text-slate-900">
                                    @if ($vendedor && $vendedor->exists)
                                        Comprador y vendedor
                                    @else
                                        Comprador
                                    @endif
                                </p>
                            </div>

                        </div>
                    </div>
                </section>

                {{-- ACCESO COMERCIAL (MITAD DERECHA) --}}
                <aside class="col-span-2 flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white">

                    @if ($vendedor && $vendedor->exists)
                        <div class="flex items-center gap-4 border-b border-slate-200 bg-slate-100 p-5">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-white text-2xl">
                                🏪
                            </div>

                            <div>
                                <h2 class="text-lg font-bold text-slate-900">
                                    Tu perfil de vendedor
                                </h2>

                                <p class="text-xs text-slate-500">
                                    Perfil comercial activo en KUBI
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col gap-3 p-5">
                            <p class="text-sm text-slate-600">
                                Ya tienes un perfil comercial registrado en KUBI.
                            </p>

                            <div class="space-y-3 rounded-lg bg-slate-50 p-3.5">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        Nombre comercial
                                    </p>
                                    <p class="mt-0.5 text-sm font-medium text-slate-900">
                                        {{ $vendedor->nombre_comercial }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        Estado
                                    </p>
                                    <p class="mt-0.5 text-sm font-medium text-slate-900">
                                        {{ ucfirst($vendedor->estado) }}
                                    </p>
                                </div>
                            </div>

                            <a href="{{ route('vendedor.perfil') }}"
                               class="mt-auto block rounded-lg border border-slate-300 px-3 py-2 text-center text-sm font-medium hover:bg-slate-100">
                                Entrar a mi perfil de vendedor
                            </a>
                        </div>

                    @else
                        <div class="flex items-center gap-4 border-b border-slate-200 bg-slate-100 p-5">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-white text-2xl">
                                🛍️
                            </div>

                            <div>
                                <h2 class="text-lg font-bold text-slate-900">
                                    ¿Quieres vender en KUBI?
                                </h2>

                                <p class="text-xs text-slate-500">
                                    Crea tu perfil comercial
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col gap-3 p-5">
                            <p class="text-sm text-slate-600">
                                Crea tu perfil comercial y comienza a ofrecer tus productos a otros usuarios.
                            </p>

                            <ul class="space-y-2 text-sm text-slate-600">
                                <li class="flex gap-2">
                                    <span class="font-bold text-slate-900">✓</span>
                                    Conserva tu cuenta de comprador.
                                </li>

                                <li class="flex gap-2">
                                    <span class="font-bold text-slate-900">✓</span>
                                    Registra el nombre de tu tienda.
                                </li>

                                <li class="flex gap-2">
                                    <span class="font-bold text-slate-900">✓</span>
                                    Publica y administra tus productos.
                                </li>
                            </ul>

                            <a href="{{ route('vendedor.convertirse') }}"
                               class="mt-auto block rounded-lg border border-slate-300 px-3 py-2 text-center text-sm font-medium hover:bg-slate-100">
                                Convertirme en vendedor
                            </a>
                        </div>

                    @endif

                </aside>

            </div>
        </div>
    </main>
</div>

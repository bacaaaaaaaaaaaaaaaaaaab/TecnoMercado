<div>
    <main class="min-h-screen bg-slate-50 text-slate-900">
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

        {{-- CONTENIDO DEL FORMULARIO --}}
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

            <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                <header>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        KUBI · Perfil comercial
                    </p>

                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        Conviértete en vendedor
                    </h1>

                    <p class="mt-2 max-w-3xl text-sm text-slate-600">
                        Completa los datos de tu tienda. Tu cuenta actual seguirá
                        funcionando como comprador y también tendrá acceso a las
                        funciones de vendedor.
                    </p>
                </header>

                <a href="{{ route('cuenta.perfil') }}"
                   class="inline-flex shrink-0 items-center text-sm font-medium text-slate-600 hover:text-black">
                    ← Regresar a mi perfil
                </a>
            </div>

            @error('conversion')
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ $message }}
            </div>
            @enderror

            <form wire:submit="convertir" class="space-y-6">

                <div class="grid grid-cols-4 gap-6">

                    {{-- Datos personales --}}
                    <section class="col-span-4 flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                        <div class="border-b border-slate-200 bg-slate-100 px-6 py-4">
                            <h2 class="text-lg font-bold text-slate-900">
                                Tus datos personales
                            </h2>

                            <p class="mt-1 text-xs text-slate-500">
                                Estos datos se obtienen de tu cuenta y no necesitas
                                registrarlos nuevamente.
                            </p>
                        </div>

                        <div class="flex flex-1 flex-col justify-between space-y-4 p-6">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="nombreUsuario" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        Nombre
                                    </label>
                                    <input
                                        id="nombreUsuario"
                                        type="text"
                                        value="{{ $usuario->nombre }}"
                                        readonly
                                        class="mt-1.5 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-600 outline-none"
                                    >
                                </div>

                                <div>
                                    <label for="apellidosUsuario" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                        Apellidos
                                    </label>
                                    <input
                                        id="apellidosUsuario"
                                        type="text"
                                        value="{{ $usuario->apellidos }}"
                                        readonly
                                        class="mt-1.5 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-600 outline-none"
                                    >
                                </div>
                            </div>

                            <div>
                                <label for="correoUsuario" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    Correo electrónico
                                </label>
                                <input
                                    id="correoUsuario"
                                    type="email"
                                    value="{{ $usuario->correo }}"
                                    readonly
                                    class="mt-1.5 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-600 outline-none"
                                >
                            </div>

                            <aside class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm leading-6 text-slate-600">
                                <strong class="font-semibold text-slate-900">Importante:</strong>

                                Al completar el registro no perderás tu cuenta de
                                comprador. Se agregará tu perfil de vendedor a la misma cuenta.
                            </aside>
                        </div>
                    </section>

                    {{-- Datos comerciales --}}
                    <section class="col-span-4 flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                        <div class="border-b border-slate-200 bg-slate-100 px-6 py-4">
                            <h2 class="text-lg font-bold text-slate-900">
                                Información de tu tienda
                            </h2>

                            <p class="mt-1 text-xs text-slate-500">
                                Estos datos identificarán tu perfil comercial
                                dentro de KUBI.
                            </p>
                        </div>

                        <div class="flex-1 space-y-4 p-6">
                            <div>
                                <label for="nombreComercial" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">
                                    Nombre comercial *
                                </label>

                                <input
                                    id="nombreComercial"
                                    type="text"
                                    wire:model="nombreComercial"
                                    maxlength="150"
                                    placeholder="Ej. Mi tienda KUBI"
                                    class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                                >

                                @error('nombreComercial')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="descripcion" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">
                                    Descripción de tu tienda
                                </label>

                                <textarea
                                    id="descripcion"
                                    wire:model="descripcion"
                                    rows="4"
                                    maxlength="1000"
                                    placeholder="Cuéntales a los compradores qué productos ofrecerás..."
                                    class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                                ></textarea>

                                @error('descripcion')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="telefonoContacto" class="block text-xs font-semibold uppercase tracking-wide text-slate-700">
                                    Teléfono de contacto
                                </label>

                                <input
                                    id="telefonoContacto"
                                    type="tel"
                                    wire:model="telefonoContacto"
                                    maxlength="20"
                                    placeholder="Número de contacto"
                                    class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                                >

                                @error('telefonoContacto')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </section>

                </div>

                {{-- Botones de acción --}}
                <div class="flex flex-wrap items-center justify-end gap-3 rounded-xl border border-slate-200 bg-white px-6 py-4 shadow-sm">
                    <a href="{{ route('cuenta.perfil') }}"
                       class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                        Cancelar
                    </a>

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="convertir"
                        class="cursor-pointer rounded-lg border border-slate-300 bg-slate-100 px-6 py-2.5 text-sm font-semibold text-slate-900 transition hover:bg-slate-200 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="convertir">
                            Crear mi perfil de vendedor
                        </span>

                        <span wire:loading wire:target="convertir">
                            Creando perfil...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

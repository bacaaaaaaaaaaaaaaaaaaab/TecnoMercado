
<div class="min-h-screen bg-slate-50">

    {{-- ENCABEZADO PRINCIPAL --}}
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col items-center gap-4 px-4 py-4 sm:flex-row">

            <a href="{{ route('home') }}"
               class="shrink-0 text-3xl font-bold tracking-tight text-slate-900">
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
                       class="inline-flex items-center rounded-lg border border-slate-300 px-5 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                        Mi cuenta
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center rounded-lg border border-slate-300 px-5 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                        Iniciar sesión
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- SEGUNDA BARRA DE NAVEGACIÓN --}}
    <nav class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-center gap-8 overflow-x-auto px-4 py-3 text-sm font-medium whitespace-nowrap">

            {{-- CATEGORÍAS --}}
            <form action="{{ route('home') }}" method="GET" class="shrink-0">
                <select
                    name="categoriaSeleccionada"
                    onchange="this.form.submit()"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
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

            <a href="{{ route('home') }}"
               class="shrink-0 text-slate-900 transition hover:text-slate-500">
                Inicio
            </a>

            <a href="{{ route('carrito.index') }}"
               class="shrink-0 text-slate-900 transition hover:text-slate-500">
                Carrito
            </a>

            <a href="{{ route('cuenta.notificaciones') }}"
               class="shrink-0 text-slate-900 transition hover:text-slate-500">
                Notificaciones
            </a>

            <a href="{{ route('cuenta.favoritos') }}"
               class="shrink-0 text-slate-900 transition hover:text-slate-500">
                Favoritos
            </a>

            <a href="{{ route('cuenta.pedidos') }}"
               class="shrink-0 text-slate-900 transition hover:text-slate-500">
                Mis pedidos
            </a>

        </div>
    </nav>

    {{-- CONTENIDO PRINCIPAL --}}
    <main class="mx-auto max-w-7xl space-y-8 px-4 py-8 sm:px-6 lg:px-8">
        {{-- ENCABEZADO DE LA PÁGINA --}}
        <section class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
            <div>

                <h1 class="text-3xl font-bold tracking-tight text-slate-900">
                    Productos publicados
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                    Administra tus publicaciones, actualiza la información
                    de tus productos y controla las existencias de tu inventario.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="rounded-xl border border-slate-200 bg-white px-5 py-2.5">
                    <p class="text-xs font-medium text-slate-500">
                        Total de productos
                    </p>
                    <p class="text-xl font-bold text-slate-900">
                        {{ $productos->count() }}
                    </p>
                </div>

                <a href="{{ route('vendedor.perfil') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                    <span>Panel Vendedor</span>
                    <span aria-hidden="true">→</span>
                </a>

                <button
                    type="button"
                    wire:click="abrirFormularioPublicacion"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span aria-hidden="true">+</span>
                    Publicar producto
                </button>
            </div>
        </section>

        {{-- MENSAJE DE SESIÓN --}}
        @if (session()->has('mensaje'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800"
                 role="status">
                {{ session('mensaje') }}
            </div>
        @endif

        {{-- ERRORES GENERALES --}}
        @error('stockFisico.*')
        <p class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            {{ $message }}
        </p>
        @enderror

        @error('stock_fisico')
        <p class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            {{ $message }}
        </p>
        @enderror

        @error('cantidad')
        <p class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            {{ $message }}
        </p>
        @enderror

        @error('producto')
        <p class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            {{ $message }}
        </p>
        @enderror

        {{-- FORMULARIO DE PUBLICACIÓN --}}
        @if ($mostrarFormularioPublicacion)
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-200 px-5 py-5 sm:px-7">
                    <h2 class="text-xl font-bold text-slate-900">
                        Publicar nuevo producto
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Completa la información para registrar tu producto en KUBI.
                    </p>
                </div>

                <form wire:submit="publicarProducto" class="space-y-6 p-5 sm:p-7">

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                        {{-- NOMBRE --}}
                        <div class="md:col-span-2">
                            <label for="nuevo-nombre" class="mb-2 block text-sm font-semibold text-slate-700">
                                Nombre del producto
                            </label>

                            <input
                                id="nuevo-nombre"
                                type="text"
                                wire:model="nuevoProducto.nombre"
                                maxlength="150"
                                required
                                placeholder="Ej. Arduino Uno R3"
                                class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                            >

                            @error('nuevoProducto.nombre')
                            <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- CATEGORÍA --}}
                        <div>
                            <label for="nuevo-categoria" class="mb-2 block text-sm font-semibold text-slate-700">
                                Categoría
                            </label>

                            <select
                                id="nuevo-categoria"
                                wire:model="nuevoProducto.id_categoria"
                                required
                                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                            >
                                <option value="">Selecciona una categoría</option>

                                @foreach ($categorias as $categoria)
                                    <option value="{{ $categoria->id_categoria }}">
                                        {{ $categoria->nombre }}
                                    </option>
                                @endforeach
                            </select>

                            @error('nuevoProducto.id_categoria')
                            <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- PRECIO --}}
                        <div>
                            <label for="nuevo-precio" class="mb-2 block text-sm font-semibold text-slate-700">
                                Precio (MXN)
                            </label>

                            <input
                                id="nuevo-precio"
                                type="number"
                                wire:model="nuevoProducto.precio"
                                min="0.01"
                                step="0.01"
                                required
                                placeholder="0.00"
                                class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                            >

                            @error('nuevoProducto.precio')
                            <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- DESCRIPCIÓN --}}
                        <div class="md:col-span-2">
                            <label for="nuevo-descripcion" class="mb-2 block text-sm font-semibold text-slate-700">
                                Descripción
                            </label>

                            <textarea
                                id="nuevo-descripcion"
                                wire:model="nuevoProducto.descripcion"
                                rows="5"
                                required
                                placeholder="Describe las características y detalles del producto..."
                                class="w-full resize-y rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                            ></textarea>

                            @error('nuevoProducto.descripcion')
                            <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- STOCK --}}
                        <div>
                            <label for="nuevo-stock" class="mb-2 block text-sm font-semibold text-slate-700">
                                Stock físico inicial
                            </label>

                            <input
                                id="nuevo-stock"
                                type="number"
                                wire:model="nuevoProducto.stock_fisico"
                                min="0"
                                step="1"
                                required
                                placeholder="Cantidad disponible"
                                class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                            >

                            @error('nuevoProducto.stock_fisico')
                            <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- IMAGEN PRINCIPAL --}}
                    <fieldset class="rounded-xl border border-slate-200 p-5">
                        <legend class="px-2 text-sm font-semibold text-slate-800">
                            Imagen principal
                        </legend>

                        <p class="mb-4 text-sm text-slate-500">
                            Obligatoria. Formatos JPG, JPEG, PNG o WEBP. Máximo 5 MB.
                        </p>

                        <input
                            type="file"
                            wire:model="imagenPrincipal"
                            accept=".jpg,.jpeg,.png,.webp"
                            required
                            class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
                        >

                        <div wire:loading wire:target="imagenPrincipal"
                             class="mt-3 text-sm text-slate-500">
                            Cargando imagen principal...
                        </div>

                        @if ($imagenPrincipal)
                            <div class="mt-4">
                                <p class="mb-2 text-xs font-medium text-slate-500">
                                    Vista previa
                                </p>
                                <img
                                    src="{{ $imagenPrincipal->temporaryUrl() }}"
                                    alt="Vista previa de la imagen principal"
                                    class="h-36 w-36 rounded-xl border border-slate-200 object-cover"
                                >
                            </div>
                        @endif

                        @error('imagenPrincipal')
                        <p class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    {{-- IMÁGENES ADICIONALES --}}
                    <fieldset class="rounded-xl border border-slate-200 p-5">
                        <legend class="px-2 text-sm font-semibold text-slate-800">
                            Imágenes adicionales
                        </legend>

                        <p class="mb-4 text-sm text-slate-500">
                            Opcionales. Puedes seleccionar hasta seis imágenes de máximo 5 MB cada una.
                        </p>

                        <input
                            type="file"
                            wire:model="imagenesAdicionales"
                            accept=".jpg,.jpeg,.png,.webp"
                            multiple
                            class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
                        >

                        <div wire:loading wire:target="imagenesAdicionales"
                             class="mt-3 text-sm text-slate-500">
                            Cargando imágenes adicionales...
                        </div>

                        @if ($imagenesAdicionales)
                            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-6">
                                @foreach ($imagenesAdicionales as $indice => $imagen)
                                    <div wire:key="imagen-adicional-{{ $indice }}">
                                        <img
                                            src="{{ $imagen->temporaryUrl() }}"
                                            alt="Vista previa de imagen adicional {{ $indice + 1 }}"
                                            class="h-28 w-full rounded-lg border border-slate-200 object-cover"
                                        >
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @error('imagenesAdicionales')
                        <p class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror

                        @error('imagenesAdicionales.*')
                        <p class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    {{-- BOTONES --}}
                    <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                        <button
                            type="button"
                            wire:click="cancelarPublicacion"
                            wire:loading.attr="disabled"
                            class="rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:opacity-50"
                        >
                            Cancelar
                        </button>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="publicarProducto, imagenPrincipal, imagenesAdicionales"
                            class="rounded-lg bg-slate-900 px-6 py-3 text-sm font-semibold text-white transition hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="publicarProducto">
                                Publicar producto
                            </span>
                            <span wire:loading wire:target="publicarProducto">
                                Publicando...
                            </span>
                        </button>
                    </div>
                </form>
            </section>
        @endif

        {{-- FORMULARIO DE EDICIÓN --}}
        @if ($mostrarFormularioEdicion)
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-200 px-5 py-5 sm:px-7">
                    <h2 class="text-xl font-bold text-slate-900">
                        Editar producto
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Actualiza los datos y las rutas de las imágenes de tu publicación.
                    </p>
                </div>

                <form wire:submit="guardarEdicion" class="space-y-6 p-5 sm:p-7">

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                        {{-- NOMBRE --}}
                        <div class="md:col-span-2">
                            <label for="edicion-nombre" class="mb-2 block text-sm font-semibold text-slate-700">
                                Nombre
                            </label>

                            <input
                                id="edicion-nombre"
                                type="text"
                                wire:model="edicion.nombre"
                                maxlength="150"
                                required
                                class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                            >

                            @error('edicion.nombre')
                            <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- CATEGORÍA --}}
                        <div>
                            <label for="edicion-categoria" class="mb-2 block text-sm font-semibold text-slate-700">
                                Categoría
                            </label>

                            <select
                                id="edicion-categoria"
                                wire:model="edicion.id_categoria"
                                required
                                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                            >
                                <option value="">Selecciona una categoría</option>

                                @foreach ($categorias as $categoria)
                                    <option value="{{ $categoria->id_categoria }}">
                                        {{ $categoria->nombre }}
                                    </option>
                                @endforeach
                            </select>

                            @error('edicion.id_categoria')
                            <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- PRECIO --}}
                        <div>
                            <label for="edicion-precio" class="mb-2 block text-sm font-semibold text-slate-700">
                                Precio (MXN)
                            </label>

                            <input
                                id="edicion-precio"
                                type="number"
                                wire:model="edicion.precio"
                                min="0.01"
                                step="0.01"
                                required
                                class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                            >

                            @error('edicion.precio')
                            <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- DESCRIPCIÓN --}}
                        <div class="md:col-span-2">
                            <label for="edicion-descripcion" class="mb-2 block text-sm font-semibold text-slate-700">
                                Descripción
                            </label>

                            <textarea
                                id="edicion-descripcion"
                                wire:model="edicion.descripcion"
                                rows="5"
                                required
                                class="w-full resize-y rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                            ></textarea>

                            @error('edicion.descripcion')
                            <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- RUTAS DE IMÁGENES --}}
                    <fieldset class="rounded-xl border border-slate-200 p-5">
                        <legend class="px-2 text-sm font-semibold text-slate-800">
                            Imágenes del producto
                        </legend>

                        <p class="mb-5 text-sm text-slate-500">
                            Indica la ruta de cada imagen. Deja vacíos los campos que no utilices.
                        </p>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            @foreach (range(1, 7) as $numero)
                                @php
                                    $campoImagen = $numero === 1
                                        ? 'imagen_principal'
                                        : 'imagen_'.$numero;
                                @endphp

                                <div wire:key="campo-edicion-{{ $campoImagen }}">
                                    <label
                                        for="edicion-{{ $campoImagen }}"
                                        class="mb-2 block text-sm font-medium text-slate-700"
                                    >
                                        {{ $numero === 1 ? 'Imagen principal' : 'Imagen '.$numero }}
                                    </label>

                                    <input
                                        id="edicion-{{ $campoImagen }}"
                                        type="text"
                                        wire:model="edicion.{{ $campoImagen }}"
                                        maxlength="255"
                                        placeholder="Ruta de la imagen"
                                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                                    >

                                    @error('edicion.'.$campoImagen)
                                    <p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                        <button
                            type="button"
                            wire:click="cancelarEdicion"
                            wire:loading.attr="disabled"
                            class="rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                        >
                            Cancelar
                        </button>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="guardarEdicion"
                            class="rounded-lg bg-slate-900 px-6 py-3 text-sm font-semibold text-white transition hover:bg-slate-700 disabled:opacity-50"
                        >
                            Guardar cambios
                        </button>
                    </div>
                </form>
            </section>
        @endif

        {{-- LISTADO DE PRODUCTOS --}}
        <section class="space-y-5">

            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-xl font-bold text-slate-900">
                        Mis publicaciones
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Consulta y administra los productos que has registrado.
                    </p>
                </div>

                <span class="text-sm font-medium text-slate-500">
                    {{ $productos->count() }} productos registrados
                </span>
            </div>

            @if ($productos->isEmpty())

                {{-- ESTADO VACÍO --}}
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-3xl text-slate-500">
                        <span aria-hidden="true">□</span>
                    </div>

                    <h3 class="mt-5 text-lg font-bold text-slate-900">
                        Aún no tienes productos registrados
                    </h3>

                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">
                        Cuando publiques tu primer producto, aparecerá aquí para que puedas administrar su información y existencias.
                    </p>

                    <button
                        type="button"
                        wire:click="abrirFormularioPublicacion"
                        wire:loading.attr="disabled"
                        class="mt-6 rounded-lg bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-700"
                    >
                        Publicar mi primer producto
                    </button>
                </div>

            @else

                {{-- TARJETAS DE PRODUCTOS --}}
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">

                    @foreach ($productos as $producto)
                        @php
                            $inventario = $producto->inventario;
                            $stockFisicoActual = $inventario?->stock_fisico ?? 0;
                            $stockReservado = $inventario?->stock_reservado ?? 0;
                            $stockDisponible = max(0, $stockFisicoActual - $stockReservado);
                        @endphp

                        <article
                            wire:key="producto-{{ $producto->id_producto }}"
                            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md"
                        >

                            {{-- INFORMACIÓN PRINCIPAL --}}
                            <div class="flex flex-col gap-4 p-5 sm:flex-row">

                                {{-- IMAGEN --}}
                                <div class="flex h-36 w-full shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-100 sm:w-36">
                                    @if ($producto->imagen_principal)
                                        <img
                                            src="{{ Storage::url($producto->imagen_principal) }}"
                                            alt="{{ $producto->nombre }}"
                                            class="h-full w-full object-contain"
                                            loading="lazy"
                                        >
                                    @else
                                        <span class="text-sm text-slate-400">
                                            Sin imagen
                                        </span>
                                    @endif
                                </div>

                                {{-- DATOS --}}
                                <div class="min-w-0 flex-1">

                                    <div class="mb-2 flex flex-wrap items-center gap-2">
                                        @if ($producto->activo)
                                            <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">
                                                Activo
                                            </span>
                                        @else
                                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                                Inactivo
                                            </span>
                                        @endif

                                        <span class="text-xs text-slate-500">
                                            {{ $producto->categoria?->nombre ?? 'Sin categoría' }}
                                        </span>
                                    </div>

                                    <h3 class="break-words text-lg font-bold text-slate-900">
                                        {{ $producto->nombre }}
                                    </h3>

                                    <p class="mt-2 text-xl font-bold text-slate-900">
                                        ${{ number_format((float) $producto->precio, 2) }}
                                        <span class="text-xs font-medium text-slate-500">MXN</span>
                                    </p>

                                    <p class="mt-2 line-clamp-3 text-sm leading-5 text-slate-500">
                                        {{ $producto->descripcion }}
                                    </p>
                                </div>
                            </div>

                            {{-- INVENTARIO --}}
                            <div class="border-t border-slate-100 bg-slate-50 px-5 py-4">
                                <h4 class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500">
                                    Inventario
                                </h4>

                                <div class="grid grid-cols-3 gap-2 text-center">

                                    <div class="rounded-lg bg-white px-2 py-3">
                                        <p class="text-xs text-slate-500">
                                            Stock físico
                                        </p>
                                        <p class="mt-1 text-lg font-bold text-slate-900">
                                            {{ $stockFisicoActual }}
                                        </p>
                                    </div>

                                    <div class="rounded-lg bg-white px-2 py-3">
                                        <p class="text-xs text-slate-500">
                                            Reservado
                                        </p>
                                        <p class="mt-1 text-lg font-bold text-slate-900">
                                            {{ $stockReservado }}
                                        </p>
                                    </div>

                                    <div class="rounded-lg bg-white px-2 py-3">
                                        <p class="text-xs text-slate-500">
                                            Disponible
                                        </p>
                                        <p class="mt-1 text-lg font-bold {{ $stockDisponible > 0 ? 'text-green-700' : 'text-red-600' }}">
                                            {{ $stockDisponible }}
                                        </p>
                                    </div>

                                </div>
                            </div>

                            {{-- ACTUALIZACIÓN DE STOCK --}}
                            <div class="border-t border-slate-100 px-5 py-4">
                                <form wire:submit="actualizarStock({{ $producto->id_producto }})"
                                      class="space-y-3">

                                    <label
                                        for="stock-{{ $producto->id_producto }}"
                                        class="block text-sm font-semibold text-slate-700"
                                    >
                                        Actualizar stock físico
                                    </label>

                                    <div class="flex flex-col gap-2 sm:flex-row">
                                        <input
                                            id="stock-{{ $producto->id_producto }}"
                                            type="number"
                                            min="{{ $stockReservado }}"
                                            step="1"
                                            wire:model="stockFisico.{{ $producto->id_producto }}"
                                            placeholder="{{ $stockFisicoActual }}"
                                            class="min-w-0 flex-1 rounded-lg border border-slate-300 px-4 py-2.5 text-sm outline-none transition focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                                        >

                                        <button
                                            type="submit"
                                            wire:loading.attr="disabled"
                                            wire:target="actualizarStock({{ $producto->id_producto }})"
                                            class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:opacity-50"
                                        >
                                            Guardar stock
                                        </button>
                                    </div>
                                </form>
                            </div>

                            {{-- ACCIONES --}}
                            <div class="flex flex-wrap gap-2 border-t border-slate-100 px-5 py-4">

                                @if ($producto->activo)
                                    <button
                                        type="button"
                                        wire:click="editar({{ $producto->id_producto }})"
                                        wire:loading.attr="disabled"
                                        wire:target="editar({{ $producto->id_producto }})"
                                        class="flex-1 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700 disabled:opacity-50"
                                    >
                                        Editar producto
                                    </button>
                                @endif

                                <button
                                    type="button"
                                    wire:click="cambiarEstado({{ $producto->id_producto }})"
                                    wire:loading.attr="disabled"
                                    wire:target="cambiarEstado({{ $producto->id_producto }})"
                                    class="flex-1 rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:opacity-50"
                                >
                                    {{ $producto->activo ? 'Desactivar publicación' : 'Reactivar publicación' }}
                                </button>

                            </div>
                        </article>
                    @endforeach

                </div>
            @endif
        </section>
    </main>
</div>

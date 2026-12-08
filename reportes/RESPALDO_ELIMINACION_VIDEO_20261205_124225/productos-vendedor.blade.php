<div>
    <header>
        <a href="{{ route('vendedor.perfil') }}">Volver al panel del vendedor</a>
        <a href="{{ route('cuenta.perfil') }}">Vista Comprador</a>
    </header>

    <main>
        <section>
            <h1>Productos publicados</h1>
            <p>Administra tus publicaciones y las existencias de tus productos.</p>
            <p>Total de productos: {{ $productos->count() }}</p>
        </section>

        <section>
            <button
                type="button"
                wire:click="abrirFormularioPublicacion"
                wire:loading.attr="disabled"
            >
                + Publicar producto
            </button>

            @if ($mostrarFormularioPublicacion)
                <section>
                    <h2>Publicar nuevo producto</h2>
                    <p>Completa la información para registrar tu producto en KUBI.</p>

                    <form wire:submit="publicarProducto">
                        <div>
                            <label for="nuevo-nombre">Nombre del producto</label>
                            <input
                                id="nuevo-nombre"
                                type="text"
                                wire:model="nuevoProducto.nombre"
                                maxlength="150"
                                required
                            >
                            @error('nuevoProducto.nombre')
                                <p role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="nuevo-categoria">Categoría</label>
                            <select
                                id="nuevo-categoria"
                                wire:model="nuevoProducto.id_categoria"
                                required
                            >
                                <option value="">Selecciona una categoría</option>
                                @foreach ($categorias as $categoria)
                                    <option value="{{ $categoria->id_categoria }}">
                                        {{ $categoria->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            @error('nuevoProducto.id_categoria')
                                <p role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="nuevo-descripcion">Descripción</label>
                            <textarea
                                id="nuevo-descripcion"
                                wire:model="nuevoProducto.descripcion"
                                rows="5"
                                required
                            ></textarea>
                            @error('nuevoProducto.descripcion')
                                <p role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="nuevo-precio">Precio (MXN)</label>
                            <input
                                id="nuevo-precio"
                                type="number"
                                wire:model="nuevoProducto.precio"
                                min="0.01"
                                step="0.01"
                                required
                            >
                            @error('nuevoProducto.precio')
                                <p role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="nuevo-stock">Stock físico inicial</label>
                            <input
                                id="nuevo-stock"
                                type="number"
                                wire:model="nuevoProducto.stock_fisico"
                                min="0"
                                step="1"
                                required
                            >
                            @error('nuevoProducto.stock_fisico')
                                <p role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <fieldset>
                            <legend>Imagen principal</legend>
                            <p>Obligatoria. Formatos JPG, JPEG, PNG o WEBP. Máximo 5 MB.</p>

                            <input
                                type="file"
                                wire:model="imagenPrincipal"
                                accept=".jpg,.jpeg,.png,.webp"
                                required
                            >

                            <div wire:loading wire:target="imagenPrincipal">
                                Cargando imagen principal...
                            </div>

                            @if ($imagenPrincipal)
                                <img
                                    src="{{ $imagenPrincipal->temporaryUrl() }}"
                                    alt="Vista previa de la imagen principal"
                                    width="160"
                                >
                            @endif

                            @error('imagenPrincipal')
                                <p role="alert">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <fieldset>
                            <legend>Imágenes adicionales</legend>
                            <p>Opcionales. Puedes seleccionar hasta seis imágenes de máximo 5 MB cada una.</p>

                            <input
                                type="file"
                                wire:model="imagenesAdicionales"
                                accept=".jpg,.jpeg,.png,.webp"
                                multiple
                            >

                            <div wire:loading wire:target="imagenesAdicionales">
                                Cargando imágenes adicionales...
                            </div>

                            @foreach ($imagenesAdicionales as $indice => $imagen)
                                <div wire:key="imagen-adicional-{{ $indice }}">
                                    <img
                                        src="{{ $imagen->temporaryUrl() }}"
                                        alt="Vista previa de imagen adicional {{ $indice + 1 }}"
                                        width="100"
                                    >
                                </div>
                            @endforeach

                            @error('imagenesAdicionales')
                                <p role="alert">{{ $message }}</p>
                            @enderror

                            @error('imagenesAdicionales.*')
                                <p role="alert">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <fieldset>
                            <legend>Video del producto</legend>
                            <p>Opcional. Formatos MP4, WEBM u OGG. Máximo 50 MB.</p>

                            <input
                                type="file"
                                wire:model="videoProducto"
                                accept=".mp4,.webm,.ogg"
                            >

                            <div wire:loading wire:target="videoProducto">
                                Cargando video...
                            </div>

                            @if ($videoProducto)
                                <p>Archivo seleccionado: {{ $videoProducto->getClientOriginalName() }}</p>
                            @endif

                            @error('videoProducto')
                                <p role="alert">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="publicarProducto, imagenPrincipal, imagenesAdicionales, videoProducto"
                        >
                            Publicar producto
                        </button>

                        <button
                            type="button"
                            wire:click="cancelarPublicacion"
                            wire:loading.attr="disabled"
                        >
                            Cancelar
                        </button>
                    </form>
                </section>
            @endif
        </section>
        @if (session()->has('mensaje'))
            <p role="status">{{ session('mensaje') }}</p>
        @endif

        @error('stockFisico.*')
            <p role="alert">{{ $message }}</p>
        @enderror

        @error('stock_fisico')
            <p role="alert">{{ $message }}</p>
        @enderror

        @error('cantidad')
            <p role="alert">{{ $message }}</p>
        @enderror

        @error('producto')
            <p role="alert">{{ $message }}</p>
        @enderror

        @if ($mostrarFormularioEdicion)
            <section>
                <h2>Editar producto</h2>

                <form wire:submit="guardarEdicion">
                    <div>
                        <label for="edicion-nombre">Nombre</label>
                        <input
                            id="edicion-nombre"
                            type="text"
                            wire:model="edicion.nombre"
                            maxlength="150"
                            required
                        >
                        @error('edicion.nombre')
                            <p role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edicion-categoria">Categoría</label>
                        <select
                            id="edicion-categoria"
                            wire:model="edicion.id_categoria"
                            required
                        >
                            <option value="">Selecciona una categoría</option>
                            @foreach ($categorias as $categoria)
                                <option value="{{ $categoria->id_categoria }}">
                                    {{ $categoria->nombre }}
                                </option>
                            @endforeach
                        </select>
                        @error('edicion.id_categoria')
                            <p role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edicion-descripcion">Descripción</label>
                        <textarea
                            id="edicion-descripcion"
                            wire:model="edicion.descripcion"
                            rows="5"
                            required
                        ></textarea>
                        @error('edicion.descripcion')
                            <p role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edicion-precio">Precio (MXN)</label>
                        <input
                            id="edicion-precio"
                            type="number"
                            wire:model="edicion.precio"
                            min="0.01"
                            step="0.01"
                            required
                        >
                        @error('edicion.precio')
                            <p role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <fieldset>
                        <legend>Imágenes del producto</legend>
                        <p>Indica la ruta de cada imagen. Deja vacíos los campos que no utilices.</p>

                        @foreach (range(1, 7) as $numero)
                            @php
                                $campoImagen = $numero === 1
                                    ? 'imagen_principal'
                                    : 'imagen_'.$numero;
                            @endphp

                            <div>
                                <label for="edicion-{{ $campoImagen }}">
                                    {{ $numero === 1 ? 'Imagen principal' : 'Imagen '.$numero }}
                                </label>

                                <input
                                    id="edicion-{{ $campoImagen }}"
                                    type="text"
                                    wire:model="edicion.{{ $campoImagen }}"
                                    maxlength="255"
                                >

                                @error('edicion.'.$campoImagen)
                                    <p role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </fieldset>

                    <div>
                        <label for="edicion-video">
                            Video del producto
                        </label>

                        @if (!empty($edicion['video']))
                            <div>
                                <p>Video actual:</p>

                                <video
                                    controls
                                    preload="metadata"
                                    playsinline
                                    style="max-width: 100%; max-height: 300px;"
                                >
                                    <source
                                        src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($edicion['video']) }}"
                                    >
                                    Tu navegador no puede reproducir este video.
                                </video>
                            </div>
                        @endif

                        <label for="edicion-video">
                            Seleccionar un video nuevo (opcional)
                        </label>

                        <input
                            id="edicion-video"
                            type="file"
                            wire:model="videoEdicion"
                            accept="video/mp4,video/webm,video/ogg"
                        >

                        <div wire:loading wire:target="videoEdicion">
                            Cargando video, espera un momento...
                        </div>

                        @if ($videoEdicion)
                            <p>
                                Archivo seleccionado:
                                {{ $videoEdicion->getClientOriginalName() }}
                            </p>
                        @endif

                        @error('videoEdicion')
                        <p role="alert">{{ $message }}</p>
                        @enderror

                        <p>
                            Si no seleccionas otro video, se conservará el actual.
                        </p>
                    </div>

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="guardarEdicion"
                    >
                        Guardar cambios
                    </button>

                    <button
                        type="button"
                        wire:click="cancelarEdicion"
                        wire:loading.attr="disabled"
                    >
                        Cancelar
                    </button>
                </form>
            </section>
        @endif

        <section>
            @if ($productos->isEmpty())
                <p>Aún no tienes productos registrados.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>Imagen</th>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th>Stock físico</th>
                            <th>Reservado</th>
                            <th>Disponible</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($productos as $producto)
                            @php
                                $inventario = $producto->inventario;
                                $stockFisicoActual = $inventario?->stock_fisico ?? 0;
                                $stockReservado = $inventario?->stock_reservado ?? 0;
                                $stockDisponible = max(0, $stockFisicoActual - $stockReservado);
                            @endphp

                            <tr wire:key="producto-{{ $producto->id_producto }}">
                                <td>
                                    @if ($producto->imagen_principal)
                                        <img
                                            src="{{ Storage::url($producto->imagen_principal) }}"
                                            alt="{{ $producto->nombre }}"
                                            width="70"
                                        >
                                    @else
                                        <span>Sin imagen</span>
                                    @endif
                                </td>

                                <td>{{ $producto->nombre }}</td>
                                <td>{{ $producto->categoria?->nombre ?? 'Sin categoría' }}</td>
                                <td>${{ number_format((float) $producto->precio, 2) }} MXN</td>
                                <td>{{ $stockFisicoActual }}</td>
                                <td>{{ $stockReservado }}</td>
                                <td>{{ $stockDisponible }}</td>
                                <td>{{ $producto->activo ? 'Activo' : 'Inactivo' }}</td>

                                <td>
                                    @if ($producto->activo)
                                        <button
                                            type="button"
                                            wire:click="editar({{ $producto->id_producto }})"
                                            wire:loading.attr="disabled"
                                            wire:target="editar({{ $producto->id_producto }})"
                                        >
                                            Editar producto
                                        </button>
                                    @endif

                                    <form wire:submit="actualizarStock({{ $producto->id_producto }})">
                                        <label for="stock-{{ $producto->id_producto }}">
                                            Nuevo stock físico
                                        </label>

                                        <input
                                            id="stock-{{ $producto->id_producto }}"
                                            type="number"
                                            min="{{ $stockReservado }}"
                                            step="1"
                                            wire:model="stockFisico.{{ $producto->id_producto }}"
                                            placeholder="{{ $stockFisicoActual }}"
                                        >

                                        <button
                                            type="submit"
                                            wire:loading.attr="disabled"
                                            wire:target="actualizarStock({{ $producto->id_producto }})"
                                        >
                                            Guardar inventario
                                        </button>
                                    </form>

                                    <button
                                        type="button"
                                        wire:click="cambiarEstado({{ $producto->id_producto }})"
                                        wire:loading.attr="disabled"
                                        wire:target="cambiarEstado({{ $producto->id_producto }})"
                                    >
                                        {{ $producto->activo ? 'Desactivar publicación' : 'Reactivar publicación' }}
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </main>
</div>

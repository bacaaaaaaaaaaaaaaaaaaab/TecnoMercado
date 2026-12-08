<?php

namespace App\Livewire\Cuenta;

use App\Models\Categoria;
use App\Models\Usuario;
use App\Services\InventarioService;
use App\Services\ProductoService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class ProductosVendedor extends Component
{
    use WithFileUploads;

    public array $stockFisico = [];

    public bool $mostrarFormularioEdicion = false;

    public ?int $idProductoEditando = null;

    public array $edicion = [];

    public bool $mostrarFormularioPublicacion = false;

    public array $nuevoProducto = [
        'id_categoria' => '',
        'nombre' => '',
        'descripcion' => '',
        'precio' => '',
        'stock_fisico' => '',
    ];

    public $imagenPrincipal = null;

    public array $imagenesAdicionales = [];

    public $videoProducto = null;

    public $videoEdicion = null;

    public function abrirFormularioPublicacion(): void
    {
        $this->cancelarEdicion();
        $this->resetValidation();

        $this->mostrarFormularioPublicacion = true;
    }

    public function cancelarPublicacion(): void
    {
        $this->mostrarFormularioPublicacion = false;

        $this->reset([
            'nuevoProducto',
            'imagenPrincipal',
            'imagenesAdicionales',
            'videoProducto',
        ]);

        $this->nuevoProducto = [
            'id_categoria' => '',
            'nombre' => '',
            'descripcion' => '',
            'precio' => '',
            'stock_fisico' => '',
        ];

        $this->resetValidation();
    }

    public function publicarProducto(): void
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        $datosValidados = $this->validate([
            'nuevoProducto.id_categoria' => [
                'required',
                'integer',
                Rule::exists('categorias', 'id_categoria')->where('activa', true),
            ],
            'nuevoProducto.nombre' => [
                'required',
                'string',
                'max:150',
            ],
            'nuevoProducto.descripcion' => [
                'required',
                'string',
            ],
            'nuevoProducto.precio' => [
                'required',
                'numeric',
                'min:0.01',
            ],
            'nuevoProducto.stock_fisico' => [
                'required',
                'integer',
                'min:0',
            ],
            'imagenPrincipal' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'imagenesAdicionales' => [
                'nullable',
                'array',
                'max:6',
            ],
            'imagenesAdicionales.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'videoProducto' => [
                'nullable',
                'file',
                'mimes:mp4,webm,ogg',
                'max:51200',
            ],
        ], [
            'nuevoProducto.id_categoria.required' => 'Selecciona una categoría.',
            'nuevoProducto.id_categoria.exists' => 'La categoría seleccionada no existe.',
            'nuevoProducto.nombre.required' => 'Escribe el nombre del producto.',
            'nuevoProducto.nombre.max' => 'El nombre no puede superar los 150 caracteres.',
            'nuevoProducto.descripcion.required' => 'Escribe una descripción.',
            'nuevoProducto.precio.required' => 'Indica el precio del producto.',
            'nuevoProducto.precio.numeric' => 'El precio debe ser un número.',
            'nuevoProducto.precio.min' => 'El precio debe ser mayor que cero.',
            'nuevoProducto.stock_fisico.required' => 'Indica el stock inicial.',
            'nuevoProducto.stock_fisico.integer' => 'El stock debe ser un número entero.',
            'nuevoProducto.stock_fisico.min' => 'El stock no puede ser negativo.',
            'imagenPrincipal.required' => 'Debes seleccionar una imagen principal.',
            'imagenPrincipal.image' => 'El archivo principal debe ser una imagen.',
            'imagenPrincipal.mimes' => 'La imagen principal debe ser JPG, JPEG, PNG o WEBP.',
            'imagenPrincipal.max' => 'La imagen principal no puede superar los 5 MB.',
            'imagenesAdicionales.max' => 'Solo puedes agregar seis imágenes adicionales.',
            'imagenesAdicionales.*.image' => 'Todos los archivos adicionales deben ser imágenes.',
            'imagenesAdicionales.*.mimes' => 'Las imágenes adicionales deben ser JPG, JPEG, PNG o WEBP.',
            'imagenesAdicionales.*.max' => 'Cada imagen adicional no puede superar los 5 MB.',
            'videoProducto.mimes' => 'El video debe estar en formato MP4, WEBM u OGG.',
            'videoProducto.max' => 'El video no puede superar los 50 MB.',
        ]);

        $archivosGuardados = [];

        try {
            $rutaImagenPrincipal = $this->imagenPrincipal->store(
                'productos/imagenes',
                'public'
            );

            $archivosGuardados[] = $rutaImagenPrincipal;

            $datos = [
                'id_categoria' => (int) $datosValidados['nuevoProducto']['id_categoria'],
                'nombre' => $datosValidados['nuevoProducto']['nombre'],
                'descripcion' => $datosValidados['nuevoProducto']['descripcion'],
                'precio' => $datosValidados['nuevoProducto']['precio'],
                'stock_fisico' => (int) $datosValidados['nuevoProducto']['stock_fisico'],
                'imagen_principal' => $rutaImagenPrincipal,
            ];

            foreach (range(2, 7) as $numero) {
                $datos['imagen_'.$numero] = null;
            }

            foreach ($this->imagenesAdicionales as $indice => $imagen) {
                $ruta = $imagen->store(
                    'productos/imagenes',
                    'public'
                );

                $archivosGuardados[] = $ruta;
                $datos['imagen_'.($indice + 2)] = $ruta;
            }

            if ($this->videoProducto) {
                $rutaVideo = $this->videoProducto->store(
                    'productos/videos',
                    'public'
                );

                $archivosGuardados[] = $rutaVideo;
                $datos['video'] = $rutaVideo;
            }

            app(ProductoService::class)->crear($usuario, $datos);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($archivosGuardados);

            throw $exception;
        }

        $this->cancelarPublicacion();

        session()->flash(
            'mensaje',
            'El producto fue publicado correctamente y su inventario inicial quedó registrado.'
        );
    }

    public function editar(int $idProducto): void
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        $producto = app(ProductoService::class)->obtener(
            $usuario,
            $idProducto
        );

        if (! $producto->activo) {
            session()->flash('mensaje', 'No puedes editar una publicación inactiva.');

            return;
        }

        $this->cancelarPublicacion();
        $this->reset('videoEdicion');
        $this->resetValidation();

        $this->idProductoEditando = $producto->id_producto;

        $this->edicion = [
            'id_categoria' => $producto->id_categoria,
            'nombre' => $producto->nombre,
            'descripcion' => $producto->descripcion,
            'precio' => $producto->precio,
            'imagen_principal' => $producto->imagen_principal,
            'imagen_2' => $producto->imagen_2,
            'imagen_3' => $producto->imagen_3,
            'imagen_4' => $producto->imagen_4,
            'imagen_5' => $producto->imagen_5,
            'imagen_6' => $producto->imagen_6,
            'imagen_7' => $producto->imagen_7,
            'video' => $producto->video,
        ];

        $this->mostrarFormularioEdicion = true;
    }

    public function cancelarEdicion(): void
    {
        $this->mostrarFormularioEdicion = false;
        $this->idProductoEditando = null;
        $this->edicion = [];

        $this->reset('videoEdicion');
        $this->resetValidation();
    }

    public function guardarEdicion(): void
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        if (! $this->idProductoEditando) {
            return;
        }

        $this->validate([
            'edicion.id_categoria' => [
                'required',
                'integer',
                Rule::exists('categorias', 'id_categoria')->where('activa', true),
            ],
            'edicion.nombre' => ['required', 'string', 'max:150'],
            'edicion.descripcion' => ['required', 'string'],
            'edicion.precio' => ['required', 'numeric', 'min:0.01'],
            'edicion.imagen_principal' => ['nullable', 'string', 'max:255'],
            'edicion.imagen_2' => ['nullable', 'string', 'max:255'],
            'edicion.imagen_3' => ['nullable', 'string', 'max:255'],
            'edicion.imagen_4' => ['nullable', 'string', 'max:255'],
            'edicion.imagen_5' => ['nullable', 'string', 'max:255'],
            'edicion.imagen_6' => ['nullable', 'string', 'max:255'],
            'edicion.imagen_7' => ['nullable', 'string', 'max:255'],
            'edicion.video' => ['nullable', 'string', 'max:255'],
            'videoEdicion' => [
                'nullable',
                'file',
                'mimes:mp4,webm,ogg',
                'max:51200',
            ],
        ], [
            'edicion.id_categoria.required' => 'Selecciona una categoría.',
            'edicion.id_categoria.exists' => 'La categoría seleccionada no existe.',
            'edicion.nombre.required' => 'Escribe el nombre del producto.',
            'edicion.nombre.max' => 'El nombre no puede superar los 150 caracteres.',
            'edicion.descripcion.required' => 'Escribe una descripción.',
            'edicion.precio.required' => 'Indica el precio del producto.',
            'edicion.precio.numeric' => 'El precio debe ser un número.',
            'edicion.precio.min' => 'El precio debe ser mayor que cero.',
            'videoEdicion.mimes' => 'El video debe estar en formato MP4, WEBM u OGG.',
            'videoEdicion.max' => 'El video no puede superar los 50 MB.',
        ]);

        $servicio = app(ProductoService::class);

        $productoAnterior = $servicio->obtener(
            $usuario,
            $this->idProductoEditando
        );

        $rutaVideoAnterior = $productoAnterior->video;
        $rutaVideoNuevo = null;

        $datos = $this->edicion;

        if ($this->videoEdicion) {
            $rutaVideoNuevo = $this->videoEdicion->store(
                'productos/videos',
                'public'
            );

            $datos['video'] = $rutaVideoNuevo;
        }

        try {
            $servicio->actualizar(
                $usuario,
                $this->idProductoEditando,
                $datos
            );
        } catch (Throwable $exception) {
            if ($rutaVideoNuevo) {
                Storage::disk('public')->delete($rutaVideoNuevo);
            }

            throw $exception;
        }

        // El video anterior solamente se elimina después de actualizar correctamente.
        if (
            $rutaVideoNuevo &&
            $rutaVideoAnterior &&
            $rutaVideoAnterior !== $rutaVideoNuevo &&
            Storage::disk('public')->exists($rutaVideoAnterior)
        ) {
            Storage::disk('public')->delete($rutaVideoAnterior);
        }

        $this->cancelarEdicion();

        session()->flash(
            'mensaje',
            'Los datos del producto fueron actualizados correctamente.'
        );
    }

    public function cambiarEstado(int $idProducto): void
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        $servicio = app(ProductoService::class);
        $producto = $servicio->obtener($usuario, $idProducto);

        if ($producto->activo) {
            $servicio->desactivar($usuario, $idProducto);
            session()->flash('mensaje', 'La publicación fue desactivada.');
        } else {
            $servicio->reactivar($usuario, $idProducto);
            session()->flash('mensaje', 'La publicación fue reactivada.');
        }

        if ($this->idProductoEditando === $idProducto) {
            $this->cancelarEdicion();
        }
    }

    public function actualizarStock(int $idProducto): void
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        $this->validate([
            "stockFisico.$idProducto" => ['required', 'integer', 'min:0'],
        ], [
            "stockFisico.$idProducto.required" => 'Indica la cantidad de existencias.',
            "stockFisico.$idProducto.integer" => 'La cantidad debe ser un número entero.',
            "stockFisico.$idProducto.min" => 'La cantidad no puede ser negativa.',
        ]);

        app(InventarioService::class)->actualizarStockFisico(
            $usuario,
            $idProducto,
            (int) $this->stockFisico[$idProducto]
        );

        session()->flash('mensaje', 'El inventario fue actualizado.');
    }

    public function render()
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        return view('livewire.cuenta.productos-vendedor', [
            'productos' => app(ProductoService::class)->listarDeVendedor($usuario),
            'categorias' => Categoria::query()
                ->where('activa', true)
                ->orderBy('id_categoria')
                ->get(),
        ])->layout('layouts.tienda', [
            'title' => 'Productos publicados',
        ]);
    }
}

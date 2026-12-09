<?php

namespace App\Livewire\Cuenta;

use App\Models\Categoria;
use App\Models\Usuario;
use App\Services\UsuarioService;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;
use Livewire\Component;

class ConvertirseVendedor extends Component
{
    public string $nombreComercial = '';

    public string $descripcion = '';

    public string $telefonoContacto = '';

    public function mount(): void
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        if ($usuario->vendedor()->exists()) {
            $this->redirectRoute('cuenta.perfil');
        }
    }

    protected function rules(): array
    {
        return [
            'nombreComercial' => [
                'required',
                'string',
                'max:150',
            ],
            'descripcion' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'telefonoContacto' => [
                'nullable',
                'string',
                'max:10',
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'nombreComercial.required' => 'El nombre de tu tienda es obligatorio.',
            'nombreComercial.max' => 'El nombre comercial no debe superar los 150 caracteres.',
            'descripcion.max' => 'La descripción no debe superar los 1000 caracteres.',
            'telefonoContacto.max' => 'El teléfono no debe superar los 10 caracteres.',
        ];
    }

    public function convertir(UsuarioService $usuarioService): void
    {
        $datos = $this->validate();

        /** @var Usuario $usuario */
        $usuario = auth()->user();

        try {
            $usuarioService->convertirEnVendedor(
                $usuario,
                trim($datos['nombreComercial']),
                filled($datos['descripcion'])
                    ? trim($datos['descripcion'])
                    : null,
                filled($datos['telefonoContacto'])
                    ? trim($datos['telefonoContacto'])
                    : null,
            );
        } catch (AuthorizationException | InvalidArgumentException $exception) {
            $this->addError('conversion', $exception->getMessage());

            return;
        }

        session()->flash(
            'success',
            '¡Tu perfil de vendedor se ha creado correctamente!'
        );

        $this->redirectRoute('vendedor.perfil');
    }

    public function render()
    {
        $categorias = Categoria::query()
            ->where('activa', true)
            ->orderBy('id_categoria')
            ->get();

        return view('livewire.cuenta.convertirse-vendedor', [
            'usuario' => auth()->user(),
            'categorias' => $categorias,
        ])->layout('layouts.tienda', [
            'title' => 'Convertirme en vendedor',
        ]);
    }
}

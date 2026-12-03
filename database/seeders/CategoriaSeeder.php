<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            [
                'nombre' => 'Microcontroladores y Placas de Desarrollo',
                'descripcion' => 'Arduino, ESP32, Raspberry Pi y otras placas de desarrollo.',
            ],
            [
                'nombre' => 'Electrónica Digital y Lógica Combinacional',
                'descripcion' => 'Circuitos lógicos, compuertas, contadores, registros y circuitos digitales.',
            ],
            [
                'nombre' => 'Componentes Pasivos',
                'descripcion' => 'Resistencias, capacitores, inductores, potenciómetros y componentes pasivos.',
            ],
            [
                'nombre' => 'Semiconductores y Componentes Activos',
                'descripcion' => 'Diodos, transistores, circuitos integrados y reguladores.',
            ],
            [
                'nombre' => 'Sensores y Módulos',
                'descripcion' => 'Sensores de temperatura, distancia, movimiento, humedad y módulos electrónicos.',
            ],
            [
                'nombre' => 'Actuadores, Motores y Controladoras (Drivers)',
                'descripcion' => 'Motores DC, servomotores, motores paso a paso y controladoras.',
            ],
            [
                'nombre' => 'Pantallas, Interfaces y Teclados',
                'descripcion' => 'Pantallas LCD, OLED, displays, teclados y módulos de interfaz.',
            ],
            [
                'nombre' => 'Prototipado, Cableado y Conectividad',
                'descripcion' => 'Protoboards, cables, conectores, terminales y accesorios de montaje.',
            ],
            [
                'nombre' => 'Fuentes de Alimentación y Energía',
                'descripcion' => 'Fuentes, baterías, cargadores, convertidores y reguladores de voltaje.',
            ],
            [
                'nombre' => 'Herramientas e Instrumentación de Laboratorio',
                'descripcion' => 'Multímetros, osciloscopios, cautines, herramientas y equipo de medición.',
            ],
            [
                'nombre' => 'Kits Académicos y Robótica',
                'descripcion' => 'Kits educativos, plataformas robóticas y conjuntos para prácticas académicas.',
            ],
        ];

        foreach ($categorias as $categoria) {
            Categoria::updateOrCreate(
                ['nombre' => $categoria['nombre']],
                [
                    'descripcion' => $categoria['descripcion'],
                    'activa' => true,
                ]
            );
        }
    }
}
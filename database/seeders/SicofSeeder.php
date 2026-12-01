<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Tarjeta;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SicofSeeder extends Seeder
{
    private function ean13(string $base): string
    {
        $suma = 0;
        for ($i = 0; $i < strlen($base); $i++) {
            $suma += (int) $base[$i] * ($i % 2 === 0 ? 1 : 3);
        }
        $digito = (10 - ($suma % 10)) % 10;
        return $base . $digito;
    }

    public function run(): void
    {
           $admin = User::updateOrCreate(
            ['email' => 'tomasadmin@sicof.com'],
            [
                'name' => 'Administrador SICOF',
                'password' => Hash::make('SicofAdmin2026'),
                'rol' => 'admin',
            ]
        );

        $cliente = User::firstOrCreate(
            ['email' => 'cliente@sicof.local'],
            [
                'name' => ' Tomas Cliente',
                'password' => Hash::make('Sicof2026'),
                'rol' => 'cliente',
            ]
        );

        Tarjeta::firstOrCreate(
            ['user_id' => $cliente->id],
            [
                'numero' => 'SICOF 4821 9034 1120',
                'saldo' => 50000,
            ]
        );

        $cats = [
            'Frutas y verduras',
            'Lácteos',
            'Despensa',
            'Aseo',
            'Bebidas',
        ];

        $catModels = [];
        foreach ($cats as $nombreCat) {
            $catModels[$nombreCat] = Categoria::firstOrCreate(['nombre' => $nombreCat]);
        }

        $productos = [
            ['nombre' => 'Plátano hartón (kg)', 'cat' => 'Frutas y verduras', 'precio' => 3200, 'stock' => 80, 'base' => '770100000001'],
            ['nombre' => 'Leche entera 1 L', 'cat' => 'Lácteos', 'precio' => 4300, 'stock' => 120, 'base' => '770100000002'],
            ['nombre' => 'Arroz 500 g', 'cat' => 'Despensa', 'precio' => 2900, 'stock' => 200, 'base' => '770100000003'],
            ['nombre' => 'Café molido 250 g', 'cat' => 'Despensa', 'precio' => 11500, 'stock' => 60, 'base' => '770100000004'],
            ['nombre' => 'Detergente 1 kg', 'cat' => 'Aseo', 'precio' => 15800, 'stock' => 40, 'base' => '770100000005'],
            ['nombre' => 'Jugo de naranja 1 L', 'cat' => 'Bebidas', 'precio' => 6900, 'stock' => 50, 'base' => '770100000006'],
        ];

        foreach ($productos as $p) {
            Producto::firstOrCreate(
                ['codigo_barras' => $this->ean13($p['base'])],
                [
                    'categoria_id' => $catModels[$p['cat']]->id,
                    'nombre' => $p['nombre'],
                    'precio' => $p['precio'],
                    'stock' => $p['stock'],
                ]
            );
        }
    }
}   
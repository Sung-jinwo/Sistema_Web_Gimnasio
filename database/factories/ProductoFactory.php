<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\ProductoSede;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'prod_nombre' => $this->faker->word.' '.$this->faker->colorName,
            'prod_precio' => $this->faker->randomFloat(2, 10, 500),
            'prod_stock_minimo' => 5,
            'fkcategoria' => Categoria::factory(),
            'fkusers' => User::factory(),
        ];
    }

    /**
     * Registra stock del producto en una sede (pivot producto_sede).
     */
    public function enSede($sedeId, ?int $cantidad = null): static
    {
        $cantidad ??= $this->faker->numberBetween(0, 100);

        return $this->afterCreating(function (Producto $producto) use ($sedeId, $cantidad) {
            ProductoSede::updateOrCreate(
                ['fkproducto' => $producto->id_productos, 'fksede' => (int) $sedeId],
                [
                    'stock' => $cantidad,
                    'estado' => (bool) ($producto->prod_estado ?? true),
                ]
            );
        });
    }
}

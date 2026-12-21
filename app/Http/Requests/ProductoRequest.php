<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'prod_nombre' => 'required|string|max:100',
            'prod_codigo' => 'nullable|string|max:20|unique:productos,prod_codigo,'.$this->route('producto').',id_productos',
            'prod_precio' => 'required|numeric|min:0.01',
            'comision' => 'nullable|numeric|min:0',
            'prod_stock_minimo' => 'nullable|integer|min:0',
            'prod_marca' => 'nullable|string|max:50',
            'fkcategoria' => 'required|exists:categorias,id_categoria',
            'stocks' => 'sometimes|array',
            'stocks.*' => 'integer|min:0|max:1000000',
        ];
    }

    public function messages(): array
    {
        return [
            'prod_nombre.required' => 'El nombre del producto es requerido',
            'prod_precio.required' => 'El precio es requerido',
            'prod_precio.numeric' => 'El precio debe ser un número',
            'prod_precio.min' => 'El precio debe ser al menos 0.01',
            'fkcategoria.required' => 'Debe seleccionar una categoría',
            'fkcategoria.exists' => 'La categoría seleccionada no existe',
        ];
    }
}

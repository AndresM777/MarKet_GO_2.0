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
        $productoId = $this->route('producto');

        return [
            'id_Producto' => [
                'required',
                'string',
                'max:7',
                $productoId ? 'exists:PRODUCTOS,id_Producto' : 'unique:PRODUCTOS,id_Producto'
            ],
            'pro_Descripcion' => 'required|string|max:30',
            'pro_UM_Compra' => 'required|exists:UNIDADES_MEDIDAS,id_Unidad_Medida',
            'fk_pro_UM_Venta' => 'required|exists:UNIDADES_MEDIDAS,id_Unidad_Medida',
            'pro_Valor_Compra' => 'required|numeric|min:0|max:99999.99',
            'pro_Precio_Venta' => 'required|numeric|min:0|max:99999.99',
            'pro_Saldo_Inicial' => 'nullable|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'id_Producto.required' => 'El código del producto es obligatorio.',
            'id_Producto.unique' => 'Este código de producto ya está registrado.',
            'pro_Descripcion.required' => 'La descripción del producto es obligatoria.',
            'pro_Descripcion.max' => 'La descripción no puede exceder 30 caracteres.',
            'pro_UM_Compra.required' => 'Debe seleccionar una unidad de medida de compra.',
            'fk_pro_UM_Venta.required' => 'Debe seleccionar una unidad de medida de venta.',
            'pro_Valor_Compra.required' => 'El valor de compra es obligatorio.',
            'pro_Valor_Compra.min' => 'El valor de compra debe ser mayor o igual a 0.',
            'pro_Precio_Venta.required' => 'El precio de venta es obligatorio.',
            'pro_Precio_Venta.min' => 'El precio de venta debe ser mayor o igual a 0.',
        ];
    }
}

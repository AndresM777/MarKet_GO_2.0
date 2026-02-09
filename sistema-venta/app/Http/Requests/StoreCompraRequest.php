<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCompraRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'id_proveedor' => 'required|exists:proveedores,id_proveedor',
            'productos' => 'required|array|min:1',
            'productos.*.id_producto' => 'required|exists:productos,id_producto',
            'productos.*.cantidad' => 'required|integer|min:1',
            'productos.*.precio' => 'required|numeric|min:0.01|max:99999.99',
        ];
    }

    public function messages()
    {
        return [
            'id_proveedor.required' => 'Debe seleccionar un proveedor.',
            'id_proveedor.exists' => 'El proveedor seleccionado no existe.',
            'productos.required' => 'Debe agregar al menos un producto.',
            'productos.min' => 'Debe agregar al menos un producto.',
            'productos.*.id_producto.required' => 'Debe seleccionar un producto.',
            'productos.*.id_producto.exists' => 'El producto seleccionado no existe.',
            'productos.*.cantidad.required' => 'La cantidad es obligatoria.',
            'productos.*.cantidad.min' => 'La cantidad debe ser al menos 1.',
            'productos.*.precio.required' => 'El precio es obligatorio.',
            'productos.*.precio.min' => 'El precio debe ser mayor a 0.',
            'productos.*.precio.max' => 'El precio no puede exceder 99999.99.',
        ];
    }

    /**
     * Validación adicional después de las reglas básicas
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Validar que el proveedor esté activo
            if ($this->id_proveedor) {
                $proveedor = \App\Models\Proveedor::find($this->id_proveedor);
                if ($proveedor && $proveedor->estado_prv !== 'ACT') {
                    $validator->errors()->add('id_proveedor', 'El proveedor seleccionado no está activo.');
                }
            }

            // Validar que no haya productos duplicados
            if ($this->productos) {
                $productosIds = collect($this->productos)->pluck('id_producto')->toArray();
                $duplicados = array_diff_assoc($productosIds, array_unique($productosIds));

                if (!empty($duplicados)) {
                    $validator->errors()->add('productos', 'No puede agregar el mismo producto más de una vez.');
                }
            }

            // Validar que los productos estén activos
            if ($this->productos) {
                foreach ($this->productos as $index => $prod) {
                    if (isset($prod['id_producto'])) {
                        $producto = \App\Models\Productos::find($prod['id_producto']);
                        if ($producto && $producto->estado_prod !== 'ACT') {
                            $validator->errors()->add(
                                "productos.{$index}.id_producto",
                                'El producto seleccionado no está activo.'
                            );
                        }
                    }
                }
            }
        });
    }
}

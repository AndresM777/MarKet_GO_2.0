<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCompraRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'id_proveedor' => 'required|exists:proveedores,id_proveedor',
            'productos' => 'nullable|array',
            'productos.*.id_producto' => 'required|exists:productos,id_producto',
            'productos.*.cantidad' => 'required|integer|min:1',
            'productos.*.precio' => 'required|numeric|min:0.01|max:99999.99',
            'nuevos_productos' => 'nullable|array',
            'nuevos_productos.*.id_producto' => 'required|exists:productos,id_producto',
            'nuevos_productos.*.cantidad' => 'required|integer|min:1',
            'nuevos_productos.*.precio' => 'required|numeric|min:0.01|max:99999.99',
            'eliminar_productos' => 'nullable|array',
            'eliminar_productos.*' => 'exists:productos,id_producto', // ✅ Cambiado a id_producto
        ];
    }

    public function messages()
    {
        return [
            'id_proveedor.required' => 'Debe seleccionar un proveedor.',
            'id_proveedor.exists' => 'El proveedor seleccionado no existe.',
            'productos.*.id_producto.required' => 'Debe seleccionar un producto.',
            'productos.*.cantidad.min' => 'La cantidad debe ser al menos 1.',
            'productos.*.precio.min' => 'El precio debe ser mayor a 0.',
            'nuevos_productos.*.id_producto.required' => 'Debe seleccionar un producto.',
            'nuevos_productos.*.cantidad.min' => 'La cantidad debe ser al menos 1.',
            'nuevos_productos.*.precio.min' => 'El precio debe ser mayor a 0.',
        ];
    }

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

            // Validar que la orden no esté anulada
            $orden = \App\Models\Compra::find($this->route('compra'));
            if ($orden && $orden->estado_oc === 'ANU') {
                $validator->errors()->add('general', 'No se puede modificar una orden anulada.');
            }
        });
    }
}

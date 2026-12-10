<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Solicitud de cotización desde el catálogo público.
 *
 * El cliente solo envía producto y cantidad: el precio lo resuelve el servidor
 * desde la ficha del producto.
 */
class StoreCotizacionPublicaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'nit_ci' => ['nullable', 'string', 'max:20'],
            'telefono' => ['required', 'string', 'min:7', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'notas' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.producto_id' => ['required', 'integer', 'exists:productos,id'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Ingresá tu nombre para preparar la cotización.',
            'telefono.required' => 'Ingresá un teléfono para que podamos contactarte.',
            'telefono.min' => 'El teléfono debe tener al menos 7 dígitos.',
            'email.email' => 'Ingresá un correo válido.',
            'items.required' => 'Agregá al menos un producto a la cotización.',
            'items.min' => 'Agregá al menos un producto a la cotización.',
            'items.max' => 'La cotización admite hasta 30 productos.',
            'items.*.producto_id.exists' => 'Uno de los productos ya no existe en el catálogo.',
            'items.*.cantidad.min' => 'La cantidad debe ser al menos 1.',
        ];
    }
}

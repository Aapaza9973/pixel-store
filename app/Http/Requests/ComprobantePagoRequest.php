<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Subida de comprobante desde la ruta pública del pedido (T42).
 *
 * La credencial es el token de la URL, que el controlador valida antes de
 * llegar acá; no hay usuario autenticado al que autorizar.
 */
class ComprobantePagoRequest extends FormRequest
{
    /** 5 MB: suficiente para la foto de una transferencia y barato de almacenar. */
    public const TAMANO_MAXIMO_KB = 5120;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'comprobante' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:'.self::TAMANO_MAXIMO_KB,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comprobante.required' => 'Adjuntá el comprobante de la transferencia.',
            'comprobante.file' => 'El comprobante no se pudo leer. Probá de nuevo.',
            'comprobante.mimes' => 'El comprobante tiene que ser una foto (JPG o PNG) o un PDF.',
            'comprobante.max' => 'El comprobante no puede superar los 5 MB.',
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\TarifaEnvio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTarifaEnvioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('crear tarifas');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'tipo' => ['required', Rule::in(TarifaEnvio::TIPOS)],
            'monto' => ['required', 'numeric', 'min:0', 'max:99999'],
            'monto_minimo' => ['required_if:tipo,gratis_desde', 'nullable', 'numeric', 'min:0', 'max:999999'],
            'zona' => ['required_if:tipo,zona', 'nullable', 'string', 'max:80'],
            'activo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'Poné un nombre para identificar la tarifa.',
            'nombre.max' => 'El nombre no puede superar 120 caracteres.',
            'tipo.required' => 'Elegí el tipo de tarifa.',
            'tipo.in' => 'El tipo debe ser fija, zona o gratis desde monto.',
            'monto.required' => 'El monto del envío es obligatorio.',
            'monto.numeric' => 'El monto debe ser un número.',
            'monto.min' => 'El monto no puede ser negativo.',
            'monto_minimo.required_if' => 'Para «gratis desde monto» el monto mínimo es obligatorio.',
            'monto_minimo.numeric' => 'El monto mínimo debe ser un número.',
            'zona.required_if' => 'Para la tarifa por zona, escribí el nombre de la zona.',
            'zona.max' => 'La zona no puede superar 80 caracteres.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $tipo = (string) $this->input('tipo');

        $this->merge([
            'activo' => $this->has('activo') ? $this->boolean('activo') : true,
            'zona' => $tipo === TarifaEnvio::ZONA ? $this->input('zona') : null,
            'monto_minimo' => $tipo === TarifaEnvio::GRATIS_DESDE ? $this->input('monto_minimo') : null,
        ]);
    }
}

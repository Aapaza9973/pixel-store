<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Cupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCuponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('editar cupones');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $cuponId = $this->route('cupon')?->id;

        return [
            'codigo' => [
                'required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('cupones', 'codigo')->ignore($cuponId),
            ],
            'tipo' => ['required', Rule::in(Cupon::TIPOS)],
            'valor' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'monto_minimo' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'usos_maximos' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'vigente_desde' => ['nullable', 'date'],
            'vigente_hasta' => ['nullable', 'date', 'after_or_equal:vigente_desde'],
            'activo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo.required' => 'El código del cupón es obligatorio.',
            'codigo.max' => 'El código no puede superar 40 caracteres.',
            'codigo.regex' => 'Usá solo letras, números, guiones y guiones bajos.',
            'codigo.unique' => 'Ya existe un cupón con ese código.',
            'tipo.required' => 'Elegí el tipo de descuento.',
            'tipo.in' => 'El tipo debe ser porcentaje o monto.',
            'valor.required' => 'El valor del cupón es obligatorio.',
            'valor.numeric' => 'El valor debe ser un número.',
            'valor.min' => 'El valor debe ser mayor que cero.',
            'monto_minimo.numeric' => 'El monto mínimo debe ser un número.',
            'usos_maximos.integer' => 'Los usos máximos deben ser un número entero.',
            'usos_maximos.min' => 'Los usos máximos deben ser al menos 1.',
            'vigente_desde.date' => 'La fecha de inicio no es válida.',
            'vigente_hasta.date' => 'La fecha de fin no es válida.',
            'vigente_hasta.after_or_equal' => 'La fecha de fin no puede ser anterior al inicio.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'codigo' => mb_strtoupper(trim((string) $this->input('codigo'))),
            'activo' => $this->boolean('activo'),
            'monto_minimo' => $this->input('monto_minimo') === '' ? null : $this->input('monto_minimo'),
            'usos_maximos' => $this->input('usos_maximos') === '' ? null : $this->input('usos_maximos'),
        ]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($this->input('tipo') === Cupon::PORCENTAJE && (float) $this->input('valor') > 100) {
                $validator->errors()->add('valor', 'Un cupón porcentual no puede superar el 100 %.');
            }
        });
    }
}

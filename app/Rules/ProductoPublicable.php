<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Producto;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Impide publicar un producto en el catálogo sin foto principal o sin
 * descripción.
 *
 * Se aplica sobre `visible_catalogo`: si el valor es falso el producto queda
 * oculto y la regla no dice nada. En la edición de un producto que ya estaba
 * visible la regla no se aplica, para no bloquear los productos viejos que
 * todavía no tienen foto.
 */
class ProductoPublicable implements ValidationRule
{
    public function __construct(private readonly ?Producto $producto = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        $faltantes = [];

        if (! ($this->producto?->tieneFotoPrincipal() ?? false) && ! request()->hasFile('imagen')) {
            $faltantes[] = 'una foto principal';
        }

        if (trim(strip_tags((string) request()->input('descripcion'))) === '') {
            $faltantes[] = 'una descripción';
        }

        if ($faltantes === []) {
            return;
        }

        $fail('No se puede publicar sin '.implode(' ni ', $faltantes).'. Cargá los datos o desmarcá «Visible en catálogo».');
    }
}

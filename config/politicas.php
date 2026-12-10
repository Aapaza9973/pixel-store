<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Políticas de devolución y garantía
|--------------------------------------------------------------------------
|
| Única fuente de los plazos que muestran /devoluciones y /terminos. Se cambian
| acá y las dos páginas se actualizan solas; no repetir los números en Blade.
|
| ⚠️ PROVISORIOS: los valores actuales (7 / 30 / 5 / 10) los propuso el equipo
| para poder redactar la política, no son una decisión del negocio. El dueño
| tiene que confirmarlos —o corregirlos— antes de firmar el acta de G16:
|   · Doc requerimientos/Checklist salida Sprint 3.md (§2, políticas legales)
|   · docs/20-plantilla-decisiones-d1.md (ficha D1-5, fiscal / legal)
|
| Mientras `confirmados_por_dueno` siga en false, /devoluciones muestra el aviso
| «plazos pendientes de confirmación». Al confirmarlos: poner
| POLITICAS_DEVOLUCIONES_CONFIRMADAS=true en el .env del servidor y el aviso
| desaparece sin tocar código.
|
*/

return [
    /** ¿El dueño confirmó estos plazos? false = la página los muestra como provisorios. */
    'confirmados_por_dueno' => env('POLITICAS_DEVOLUCIONES_CONFIRMADAS', false),

    /** Días corridos desde la entrega para devolver un producto sin uso. */
    'devolucion_dias' => 7,

    /** Días corridos desde la entrega con garantía por falla de fábrica. */
    'garantia_dias' => 30,

    /** Días hábiles que tarda la revisión técnica de un producto devuelto. */
    'revision_dias_habiles' => 5,

    /** Días hábiles para reembolsar una vez aprobada la devolución. */
    'reembolso_dias_habiles' => 10,

    /** Días de validez de una cotización pedida desde el catálogo público. */
    'validez_cotizacion_dias' => 7,
];

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $categoria_id
 * @property int|null $marca_id
 * @property string $nombre
 * @property string $slug
 * @property string|null $descripcion
 * @property string $precio_unitario
 * @property string|null $costo
 * @property int $stock
 * @property int $umbral_alerta
 * @property bool $maneja_numero_serie
 * @property string|null $sku
 * @property string|null $codigo_barras
 * @property bool $visible_catalogo
 * @property bool $ocultar_si_sin_stock
 * @property-read Categoria|null $categoria
 * @property-read Marca|null $marca
 */
class Producto extends Model
{
    /** @use HasFactory<Factory<Producto>> */
    use HasFactory;

    protected $table = 'productos';

    protected $fillable = [
        'categoria_id', 'marca_id', 'nombre', 'slug', 'descripcion',
        'precio_unitario', 'costo', 'stock', 'umbral_alerta',
        'maneja_numero_serie', 'sku', 'codigo_barras',
        'visible_catalogo', 'ocultar_si_sin_stock',
    ];

    /**
     * Todo producto necesita slug: es la URL pública de su ficha.
     * Se genera al guardar si no vino en el formulario.
     */
    protected static function booted(): void
    {
        static::saving(function (Producto $producto): void {
            if (blank($producto->slug)) {
                $producto->slug = static::slugUnico((string) $producto->nombre);
            }
        });

        // Las filas de la galería caen en cascada, pero sus archivos no. Se
        // borran acá para cubrir el panel, los seeders y tinker; cada fila
        // borra sus archivos en su propio evento `deleting`.
        static::deleting(function (Producto $producto): void {
            $producto->imagenesGaleria()->get()->each->delete();
        });
    }

    protected static function slugUnico(string $nombre): string
    {
        $base = Str::slug($nombre) ?: 'producto';
        $slug = $base;
        $sufijo = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$sufijo++;
        }

        return $slug;
    }

    protected $casts = [
        'precio_unitario' => 'decimal:2',
        'costo' => 'decimal:2',
        'maneja_numero_serie' => 'boolean',
        'visible_catalogo' => 'boolean',
        'ocultar_si_sin_stock' => 'boolean',
    ];

    /**
     * @return BelongsTo<Categoria, $this>
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    /**
     * @return BelongsTo<Marca, $this>
     */
    public function marca(): BelongsTo
    {
        return $this->belongsTo(Marca::class);
    }

    /**
     * @return HasMany<ProductoAtributo, $this>
     */
    public function atributos(): HasMany
    {
        return $this->hasMany(ProductoAtributo::class);
    }

    /**
     * @return HasMany<MovimientoStock, $this>
     */
    public function movimientosStock(): HasMany
    {
        return $this->hasMany(MovimientoStock::class);
    }

    /**
     * @return HasMany<AlertaStock, $this>
     */
    public function alertasStock(): HasMany
    {
        return $this->hasMany(AlertaStock::class);
    }

    /**
     * @return HasMany<NumeroSerie, $this>
     */
    public function numerosSerie(): HasMany
    {
        return $this->hasMany(NumeroSerie::class, 'producto_id');
    }

    /**
     * @return HasMany<StockUbicacion, $this>
     */
    public function stockUbicaciones(): HasMany
    {
        return $this->hasMany(StockUbicacion::class);
    }

    /**
     * @return HasMany<DetalleVenta, $this>
     */
    public function detalleVentas(): HasMany
    {
        return $this->hasMany(DetalleVenta::class, 'producto_id');
    }

    /**
     * Galería del producto y única fuente de su foto.
     *
     * @return HasMany<ProductoImagen, $this>
     */
    public function imagenesGaleria(): HasMany
    {
        return $this->hasMany(ProductoImagen::class, 'producto_id')->orderBy('orden');
    }

    /**
     * 2.8.4: visible en catálogo y, si el producto lo pide, con stock > 0.
     */
    /**
     * @param  Builder<Producto>  $query
     * @return Builder<Producto>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('visible_catalogo', true)
            ->where(function ($query) {
                $query->where('ocultar_si_sin_stock', false)
                    ->orWhere('stock', '>', 0);
            });
    }

    public function scopeStockBajo($query)
    {
        return $query->whereColumn('stock', '<=', 'umbral_alerta');
    }

    /**
     * Búsqueda por nombre, SKU o código de barras.
     *
     * Combina coincidencia exacta (ILIKE) con búsqueda difusa de Postgres:
     * `unaccent` ignora tildes y `similarity` (pg_trgm) tolera errores de
     * tipeo. Las extensiones las declara `database/schema/pgsql-schema.sql`.
     */
    public function scopeBuscar($query, string $termino)
    {
        $termino = trim($termino);

        if ($termino === '') {
            return $query;
        }

        $escapado = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $termino);
        $like = '%'.$escapado.'%';

        return $query->where(function ($q) use ($like, $termino) {
            $q->where('nombre', 'ILIKE', $like)
                ->orWhere('sku', 'ILIKE', $like)
                ->orWhere('codigo_barras', 'ILIKE', $like)
                ->orWhereRaw('unaccent(nombre) ILIKE unaccent(?)', [$like])
                // La difusa se aplica solo al nombre: el SKU es un identificador
                // exacto. Umbral 0.35 medido: un typo real da 0.5, mientras que
                // 'AMD Ryzen 9 5900X' contra 'CPU-AMD-5600X' da 0.28.
                ->orWhereRaw('similarity(lower(unaccent(nombre)), lower(unaccent(?))) >= 0.35', [$termino]);
        });
    }

    public function tieneStockBajo(): bool
    {
        return $this->stock <= $this->umbral_alerta;
    }

    /**
     * Hay foto principal: la galería es la única fuente.
     *
     * Con `with('imagenesGaleria')` no hace consultas extra: usa la colección.
     */
    public function tieneFotoPrincipal(): bool
    {
        return $this->imagenesGaleria->isNotEmpty();
    }

    /**
     * Foto que muestra el catálogo: la principal de la galería o la primera.
     * La galería es la única fuente; no hay columna de respaldo.
     */
    public function fotoPrincipal(): ?ProductoImagen
    {
        return $this->imagenesGaleria->firstWhere('es_principal', true)
            ?? $this->imagenesGaleria->first();
    }

    /**
     * Descripción con texto real: HTML vacío o solo espacios no cuentan.
     */
    public function tieneDescripcion(): bool
    {
        return trim(strip_tags((string) $this->descripcion)) !== '';
    }

    /**
     * Contraparte en SQL de `tieneDescripcion()`: quita las etiquetas HTML y
     * los espacios. Postgres no tiene `strip_tags`, así que se usa una
     * expresión regular equivalente.
     *
     * @param  Builder<Producto>  $query
     * @return Builder<Producto>
     */
    public function scopeSinDescripcion(Builder $query): Builder
    {
        return $query->whereRaw("trim(regexp_replace(coalesce(descripcion, ''), '<[^>]*>', '', 'g')) = ''");
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string|null $session_token
 * @property int $producto_id
 * @property-read User|null $user
 * @property-read Producto|null $producto
 */
class Favorito extends Model
{
    /** @use HasFactory<Factory<Favorito>> */
    use HasFactory;

    protected $table = 'favoritos';

    protected $fillable = [
        'user_id',
        'session_token',
        'producto_id',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'producto_id' => 'integer',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}

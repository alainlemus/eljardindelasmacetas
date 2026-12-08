<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Precio de promoción para todo el catálogo (p. ej. "Promo Navidad: $150 c/u"),
 * administrado desde el panel. Mientras está vigente, las figuras cuyo precio es mayor
 * se muestran con el precio normal tachado y el de promoción; al apagarla vuelven solas.
 * El precio guardado de cada figura nunca se modifica.
 */
class Promotion extends Model
{
    private const CACHE_KEY = 'promotions.active';

    protected $fillable = [
        'name',
        'price',
        'only_in_stock',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'only_in_stock' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /** Para no ir al caché en cada tarjeta del catálogo: se recuerda durante la misma petición. */
    private static ?Promotion $resolved = null;

    private static ?int $resolvedFor = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        static::$resolved = null;
        static::$resolvedFor = null;
    }

    /** Promoción vigente ahora (activa y dentro de sus fechas), o null. */
    public static function current(): ?Promotion
    {
        $requestId = spl_object_id(request());

        if (static::$resolvedFor === $requestId) {
            return static::$resolved;
        }

        // Se guardan arreglos (ver SocialLink::active); las fechas se revisan al leer para
        // que la promoción empiece y termine sola sin tener que limpiar el caché.
        $rows = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()
            ->where('is_active', true)
            ->orderByDesc('id')
            ->get()
            ->map(fn (Promotion $promo) => $promo->getAttributes())
            ->all());

        $now = Carbon::now();

        static::$resolved = static::hydrate(is_array($rows) ? $rows : [])
            ->first(fn (Promotion $promo) => $promo->isRunningAt($now));
        static::$resolvedFor = $requestId;

        return static::$resolved;
    }

    public function isRunningAt(Carbon $moment): bool
    {
        return $this->is_active
            && (! $this->starts_at || $this->starts_at->lte($moment))
            && (! $this->ends_at || $this->ends_at->gte($moment));
    }

    /** Si esta promoción baja el precio de la figura (nunca lo sube). */
    public function appliesTo(Figure $figure): bool
    {
        return (float) $figure->price > (float) $this->price
            && (! $this->only_in_stock || $figure->stock > 0);
    }
}

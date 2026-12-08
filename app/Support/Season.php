<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Temporadas del año que cambian la decoración del catálogo.
 * Navidad: del 1 de diciembre al 6 de enero (Día de Reyes), en hora de México;
 * se enciende y se apaga sola cada año.
 */
class Season
{
    private const TIMEZONE = 'America/Mexico_City';

    public static function isChristmas(?Carbon $moment = null): bool
    {
        $now = ($moment ?? Carbon::now())->copy()->timezone(self::TIMEZONE);

        return $now->month === 12 || ($now->month === 1 && $now->day <= 6);
    }
}

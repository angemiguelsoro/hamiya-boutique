<?php

if (! function_exists('money')) {
    /** Formate un montant : 125 000 FCFA */
    function money(float|int|string|null $amount, bool $withCurrency = true): string
    {
        $formatted = number_format((float) $amount, 0, ',', ' ');

        return $withCurrency ? $formatted.' '.config('app.currency') : $formatted;
    }
}

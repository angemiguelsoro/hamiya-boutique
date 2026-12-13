<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Mois sélectionné via ?mois=2026-12 (par défaut : mois en cours). */
    protected function selectedMonth(Request $request): Carbon
    {
        $value = $request->query('mois');
        if (is_string($value) && preg_match('/^\d{4}-\d{2}$/', $value)) {
            return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfMonth();
        }

        return now()->startOfMonth();
    }
}

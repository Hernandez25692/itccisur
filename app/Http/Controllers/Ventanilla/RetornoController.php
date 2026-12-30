<?php

namespace App\Http\Controllers\Ventanilla;

/** Reporte diario de retornos: funciona igual que el control diario de ingresos. */
class RetornoController extends IngresoController
{
    protected string $tipo = 'retornos';
}

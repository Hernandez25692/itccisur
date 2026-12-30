<?php

namespace App\Models\Ventanilla;

/** Un recibo retornado lleva los mismos datos que un ingreso, en su propia tabla. */
class Retorno extends Ingreso
{
    protected $table = 'ventanilla_retornos';
}

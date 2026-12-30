<?php

namespace App\Models\Ventanilla;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ingreso extends Model
{
    protected $table = 'ventanilla_ingresos';

    protected $fillable = [
        'receptor_id', 'fecha_corte', 'no_recibo', 'codigo', 'banco', 'fecha_pago', 'subtotal', 'presentacion',
    ];

    protected $casts = [
        'fecha_corte' => 'date:Y-m-d',
        'fecha_pago' => 'date:Y-m-d',
        'subtotal' => 'decimal:2',
    ];

    public function receptor(): BelongsTo
    {
        return $this->belongsTo(Receptor::class);
    }
}

<?php

namespace App\Models\Ventanilla;

use App\Models\User;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Receptor extends Model
{
    protected $table = 'ventanilla_receptores';

    protected $fillable = ['nombre', 'alias', 'user_id', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    // El formato pide solo mayúsculas
    protected function nombre(): Attribute
    {
        return Attribute::set(fn (string $valor) => mb_strtoupper(trim($valor)));
    }

    protected function alias(): Attribute
    {
        return Attribute::set(fn (string $valor) => mb_strtoupper(trim($valor)));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ingresos(): HasMany
    {
        return $this->hasMany(Ingreso::class);
    }

    public function retornos(): HasMany
    {
        return $this->hasMany(Retorno::class);
    }
}

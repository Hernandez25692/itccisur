<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mismas columnas que ventanilla_ingresos
        Schema::create('ventanilla_retornos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receptor_id')->constrained('ventanilla_receptores')->restrictOnDelete();
            $table->date('fecha_corte');
            $table->string('no_recibo', 20)->index();
            $table->string('codigo', 10);
            $table->string('banco', 50);
            $table->date('fecha_pago');
            $table->decimal('subtotal', 12, 2);
            $table->string('presentacion', 30);
            $table->timestamps();

            $table->index(['fecha_corte', 'receptor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventanilla_retornos');
    }
};

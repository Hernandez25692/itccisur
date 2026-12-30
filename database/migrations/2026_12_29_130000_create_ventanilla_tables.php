<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventanilla_receptores', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');            // como sale impreso en el reporte
            $table->string('alias', 20)->unique(); // como sale en la columna RECEPTOR y en las hojas
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('ventanilla_ingresos', function (Blueprint $table) {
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

        foreach ([
            'ANGIE' => 'ANGIE PAOLA MARTÍNEZ SANDOVAL',
            'ELDER' => 'ELDER ALONZO ESPINAL',
            'KEVIN' => 'KEVIN DANIEL CORRALES OSORTO',
        ] as $alias => $nombre) {
            DB::table('ventanilla_receptores')->insert([
                'alias' => $alias,
                'nombre' => $nombre,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Aquí y no solo en el seeder, porque en producción se despliega con migrate
        Role::findOrCreate('receptor');
        Role::findOrCreate('control_produccion');
    }

    public function down(): void
    {
        Schema::dropIfExists('ventanilla_ingresos');
        Schema::dropIfExists('ventanilla_receptores');
        // Los roles se conservan: pueden tener usuarios asignados
    }
};

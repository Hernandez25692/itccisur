<?php

use App\Services\Vistas;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('foto_perfil')->nullable()->after('email');
        });

        Vistas::sincronizar();
    }

    public function down(): void
    {
        Permission::where('name', 'like', Vistas::PREFIJO.'%')->get()->each->delete();

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('foto_perfil');
        });
    }
};

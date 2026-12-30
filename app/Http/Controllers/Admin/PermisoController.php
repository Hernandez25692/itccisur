<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Vistas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class PermisoController extends Controller
{
    public function index()
    {
        return view('admin.permisos.index', [
            'roles' => $this->roles()->with('permissions')->withCount('users')->orderBy('name')->get(),
            'secciones' => collect(config('vistas.vistas'))->groupBy('seccion', preserveKeys: true),
        ]);
    }

    public function update(Request $request)
    {
        $datos = $request->validate([
            'permisos' => ['array'],
            'permisos.*' => ['array'],
            'permisos.*.*' => [Rule::in(array_keys(config('vistas.vistas')))],
        ]);

        DB::transaction(function () use ($datos) {
            foreach ($this->roles()->with('permissions')->get() as $rol) {
                // Se conservan los permisos que no sean de vistas
                $otros = $rol->permissions->pluck('name')->reject(fn ($p) => str_starts_with($p, Vistas::PREFIJO));
                $marcados = array_map(fn ($clave) => Vistas::PREFIJO.$clave, $datos['permisos'][$rol->id] ?? []);

                $rol->syncPermissions([...$otros, ...$marcados]);
            }
        });

        return redirect()->route('admin.permisos.index')->with('success', 'Permisos guardados. Se aplican desde la próxima página que abra cada usuario.');
    }

    /** admin_ti no se edita: siempre ve todo, para que nadie quede fuera por error. */
    private function roles()
    {
        return Role::where('guard_name', 'web')->where('name', '!=', 'admin_ti');
    }
}

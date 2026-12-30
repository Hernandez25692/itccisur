<?php

namespace App\Http\Controllers\Ventanilla;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Ventanilla\Receptor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReceptorController extends Controller
{
    public function index()
    {
        return view('ventanilla.receptores.index', [
            'receptores' => Receptor::with('user')->orderByDesc('activo')->orderBy('alias')->get(),
        ]);
    }

    public function create()
    {
        return $this->formulario(new Receptor(['activo' => true]));
    }

    public function store(Request $request)
    {
        Receptor::create($this->validar($request, new Receptor));

        return redirect()->route('ventanilla.receptores.index')->with('success', 'Receptor agregado.');
    }

    public function edit(Receptor $receptor)
    {
        return $this->formulario($receptor);
    }

    public function update(Request $request, Receptor $receptor)
    {
        $receptor->update($this->validar($request, $receptor));

        return redirect()->route('ventanilla.receptores.index')->with('success', 'Receptor actualizado.');
    }

    private function formulario(Receptor $receptor)
    {
        // Usuarios con rol receptor que no estén ya vinculados a otra persona
        $ocupados = Receptor::whereNotNull('user_id')->whereKeyNot($receptor->id ?? 0)->pluck('user_id');

        return view('ventanilla.receptores.form', [
            'receptor' => $receptor,
            'usuarios' => User::role('receptor')->whereNotIn('id', $ocupados)->orderBy('name')->get(),
        ]);
    }

    private function validar(Request $request, Receptor $receptor): array
    {
        $request->merge(['alias' => mb_strtoupper(trim((string) $request->input('alias')))]);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60'],
            // Da nombre a las hojas de Excel, que no admiten símbolos
            'alias' => ['required', 'string', 'max:20', 'regex:/^[\pL\d ]+$/u', Rule::unique('ventanilla_receptores')->ignore($receptor->id)],
            'user_id' => [
                'nullable',
                Rule::in(User::role('receptor')->pluck('id')),
                Rule::unique('ventanilla_receptores')->ignore($receptor->id),
            ],
        ], [
            'alias.regex' => 'El nombre corto solo puede llevar letras, números y espacios.',
            'user_id.in' => 'El usuario elegido no tiene el rol receptor.',
        ], ['alias' => 'nombre corto', 'user_id' => 'usuario']);

        return $datos + ['user_id' => null, 'activo' => $request->boolean('activo')];
    }
}

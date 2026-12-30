<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function guardarFoto(Request $request): RedirectResponse
    {
        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
        ], ['foto.dimensions' => 'La foto es demasiado grande. Use una de hasta 6000 x 6000 píxeles.'], ['foto' => 'foto']);

        $imagen = @imagecreatefromstring($request->file('foto')->get());

        if (! $imagen) {
            throw ValidationException::withMessages(['foto' => 'No se pudo leer la foto. Pruebe con otra imagen.']);
        }

        // Cuadro centrado de 400 px. Al volver a crear la imagen se van los datos ocultos (ubicación, cámara)
        $lado = min(imagesx($imagen), imagesy($imagen));
        $cuadro = imagecreatetruecolor(400, 400);
        imagefill($cuadro, 0, 0, imagecolorallocate($cuadro, 255, 255, 255));
        imagecopyresampled($cuadro, $imagen, 0, 0, intdiv(imagesx($imagen) - $lado, 2), intdiv(imagesy($imagen) - $lado, 2), 400, 400, $lado, $lado);
        ob_start();
        imagejpeg($cuadro, null, 88);
        $jpg = ob_get_clean();

        $ruta = 'perfiles/'.$request->user()->id.'-'.Str::random(12).'.jpg';
        Storage::disk('local')->put($ruta, $jpg);
        $this->cambiarFoto($request->user(), $ruta);

        return Redirect::route('profile.edit')->with('status', 'foto-guardada');
    }

    public function quitarFoto(Request $request): RedirectResponse
    {
        $this->cambiarFoto($request->user(), null);

        return Redirect::route('profile.edit')->with('status', 'foto-quitada');
    }

    /** Cada quien ve su foto; admin_ti, la de todos. */
    public function foto(Request $request, User $user)
    {
        abort_unless($request->user()->is($user) || $request->user()->hasRole('admin_ti'), 403);
        abort_unless($user->foto_perfil && Storage::disk('local')->exists($user->foto_perfil), 404);

        return Storage::disk('local')->response($user->foto_perfil, null, ['Cache-Control' => 'private, max-age=604800']);
    }

    private function cambiarFoto(User $user, ?string $ruta): void
    {
        $anterior = $user->foto_perfil;
        $user->forceFill(['foto_perfil' => $ruta])->save();

        if ($anterior) {
            Storage::disk('local')->delete($anterior);
        }
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}

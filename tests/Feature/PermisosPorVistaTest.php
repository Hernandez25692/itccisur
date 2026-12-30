<?php

use App\Models\User;
use App\Services\Vistas;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

// Los permisos y los demás roles los crean las migraciones
beforeEach(fn () => Role::findOrCreate('admin_ti'));

function pvUsuario(?string $rol = null): User
{
    $usuario = User::factory()->create();

    return $rol ? $usuario->assignRole($rol) : $usuario;
}

function pvPermisos(): array
{
    return Role::where('name', '!=', 'admin_ti')->get()
        ->mapWithKeys(fn ($r) => [$r->id => $r->permissions->map(fn ($p) => substr($p->name, 4))->all()])->all();
}

it('reparte las vistas de ventanilla y deja QR Validaciones solo a admin_ti', function () {
    foreach (['receptor', 'control_produccion', 'GOR_Gerencia', 'admin_ti'] as $rol) {
        foreach (['ingresos', 'retornos'] as $tipo) {
            $this->actingAs(pvUsuario($rol))->get(route("ventanilla.{$tipo}.index"))->assertOk();
        }
        $respuesta = $this->actingAs(pvUsuario($rol))->get(route('validaciones_qr.index'));
        $rol === 'admin_ti' ? $respuesta->assertOk() : $respuesta->assertForbidden();
    }

    $this->actingAs(pvUsuario('GOR_Gerencia'))->get(route('ventanilla.ingresos.index'))->assertSee('Consolidado de todos los receptores');
    $this->actingAs(pvUsuario('GOR_Gerencia'))->get(route('ventanilla.receptores.index'))->assertOk();
    $this->actingAs(pvUsuario('receptor'))->get(route('ventanilla.receptores.index'))->assertForbidden();
    $this->actingAs(pvUsuario('gerencia'))->get(route('ventanilla.ingresos.index'))->assertForbidden();
});

it('muestra en el menú solo lo que el rol puede abrir, y todo lo que muestra abre', function (string $rol) {
    $usuario = pvUsuario($rol);
    $this->actingAs($usuario)->get(route('dashboard'))->assertOk();
    $rutas = collect(Vistas::menu($usuario))->flatten(1)->pluck('ruta');
    $todas = collect(config('vistas.menu'))->flatten(1)->pluck('ruta');

    foreach ($todas as $ruta) {
        // Se mira el acceso y no un 200: hay reportes con funciones de MySQL que sqlite no tiene
        $estado = $this->actingAs($usuario)->get(route($ruta))->status();
        expect($estado === 403)->toBe(! $rutas->contains($ruta), "{$ruta} respondió {$estado}");
    }
})->with(['admin_ti', 'gerencia', 'usuario', 'calendario', 'GOR', 'GOR_Gerencia', 'cobranza', 'rrhh', 'receptor', 'control_produccion']);

it('marca una sola opción del menú como actual', function () {
    foreach (['calendario-editorial.dashboard', 'calendario-editorial.index', 'cobranza.reportes.pagos', 'cobranza.empresas.index', 'admin.permisos.index'] as $ruta) {
        $html = $this->actingAs(pvUsuario('admin_ti'))->get(route($ruta))->assertOk()->getContent();
        // Una en el menú de escritorio y la misma en el de móvil
        expect(preg_match_all('/title="[^"]*"\s+aria-current="page"/', $html))->toBe(2, $ruta);
    }
});

it('deja a admin_ti cambiar quién ve cada vista', function () {
    $admin = pvUsuario('admin_ti');
    $gerente = pvUsuario('gerencia');
    $this->actingAs($admin)->get(route('admin.permisos.index'))->assertOk()->assertSee('QR Validaciones');

    $permisos = pvPermisos();
    $id = Role::findByName('gerencia')->id;
    $permisos[$id] = [...array_diff($permisos[$id], ['bitacora']), 'validaciones_qr'];
    $this->put(route('admin.permisos.update'), ['permisos' => $permisos])->assertRedirect()->assertSessionHasNoErrors();

    $this->actingAs($gerente->fresh())->get(route('validaciones_qr.index'))->assertOk();
    $this->get(route('bitacora.index'))->assertForbidden();
    $this->actingAs(pvUsuario('receptor'))->get(route('ventanilla.ingresos.index'))->assertOk();

    // Desmarcar todo no saca a admin_ti
    $this->actingAs($admin)->put(route('admin.permisos.update'), [])->assertRedirect();
    $this->get(route('bitacora.index'))->assertOk();
    $this->actingAs(pvUsuario('receptor'))->get(route('ventanilla.ingresos.index'))->assertForbidden();

    $this->actingAs($admin)->put(route('admin.permisos.update'), ['permisos' => [$id => ['inventada']]])->assertSessionHasErrors();
});

it('no deja a otros roles entrar a los permisos ni cambiarlos', function () {
    foreach (['gerencia', 'receptor', null] as $rol) {
        $this->actingAs(pvUsuario($rol))->get(route('admin.permisos.index'))->assertForbidden();
        $this->put(route('admin.permisos.update'), [])->assertForbidden();
    }
});

it('un receptor con otro rol sin permiso de ventanilla sigue viendo solo lo suyo', function () {
    $usuario = pvUsuario('receptor')->assignRole('usuario');
    $this->actingAs($usuario)->get(route('ventanilla.ingresos.index'))->assertOk()->assertDontSee('Consolidado de todos');
});

it('sincronizar no pisa lo que ya marcó el admin', function () {
    Role::findByName('gerencia')->revokePermissionTo('ver bitacora');
    Vistas::sincronizar();
    expect(Role::findByName('gerencia')->fresh()->hasPermissionTo('ver bitacora'))->toBeFalse();
});

it('exige sesión en todas las rutas internas', function () {
    $publicas = ['/', 'up', 'login', 'register', 'forgot-password', 'reset-password/{token}', 'reset-password', 'validar/{token}', 'qr/{token}', 'qr-preview/{token}'];
    $abiertas = collect(Route::getRoutes()->getRoutes())
        ->reject(fn ($r) => str_starts_with($r->uri(), 'api/') || str_starts_with($r->uri(), 'storage/') || in_array($r->uri(), $publicas))
        ->reject(fn ($r) => in_array('auth', $r->gatherMiddleware()))
        ->map->uri()->values()->all();

    expect($abiertas)->toBe([]);
});

it('guarda, muestra y quita la foto de perfil', function () {
    Storage::fake('local');
    $usuario = pvUsuario('receptor');

    $this->actingAs($usuario)->post(route('profile.foto.guardar'), ['foto' => UploadedFile::fake()->image('yo.png', 900, 500)])->assertSessionHasNoErrors();
    $primera = $usuario->fresh()->foto_perfil;
    Storage::disk('local')->assertExists($primera);
    expect(array_slice(getimagesizefromstring(Storage::disk('local')->get($primera)), 0, 2))->toBe([400, 400]);

    $this->actingAs($usuario->fresh())->get($usuario->fresh()->foto_url)->assertOk()->assertHeader('content-type', 'image/jpeg');
    $this->get(route('dashboard'))->assertSee($usuario->fresh()->foto_url);

    // Otro usuario no la ve; admin_ti sí
    $this->actingAs(pvUsuario('receptor'))->get(route('profile.foto', $usuario))->assertForbidden();
    $this->actingAs(pvUsuario('admin_ti'))->get(route('profile.foto', $usuario))->assertOk();

    // Al cambiarla se borra la anterior, y al quitarla no queda ninguna
    $this->actingAs($usuario->fresh())->post(route('profile.foto.guardar'), ['foto' => UploadedFile::fake()->image('otra.jpg', 300, 700)]);
    Storage::disk('local')->assertMissing($primera);
    $this->actingAs($usuario->fresh())->delete(route('profile.foto.quitar'))->assertRedirect();
    expect($usuario->fresh()->foto_perfil)->toBeNull()->and(Storage::disk('local')->allFiles('perfiles'))->toBe([]);
});

it('rechaza archivos que no son fotos', function () {
    Storage::fake('local');
    foreach ([UploadedFile::fake()->create('virus.php', 10), UploadedFile::fake()->create('foto.jpg', 10, 'image/jpeg'), UploadedFile::fake()->createWithContent('x.svg', '<svg/>')] as $archivo) {
        $this->actingAs(pvUsuario())->post(route('profile.foto.guardar'), ['foto' => $archivo])->assertSessionHasErrors('foto');
    }
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

<x-app-layout>
    @include('ventanilla.estilos')
    <style>
        .pf { max-width: 900px; margin: 0 auto; }
        .pf .tarjeta { border: 1px solid #e2e8f0; border-radius: 12px; padding: 22px; margin-bottom: 18px; background: #fff; }
        .pf .tarjeta h2 { margin: 0 0 2px; }
        .pf .tarjeta > .sub { margin-bottom: 16px; }
        .pf .foto { display: flex; flex-wrap: wrap; align-items: center; gap: 22px; }
        .pf .campos { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 0 18px; }
        .pf .campo { max-width: none; }
        .pf .campo .mal { border-color: #dc2626; background: #fef2f2; }
        .pf .campo input:disabled { background: #f1f5f9; color: #64748b; cursor: not-allowed; }
        .pf .error { color: #b91c1c; font-size: 13px; margin: 4px 0 0; }
        .pf .clave { position: relative; }
        .pf .clave input { padding-right: 40px !important; }
        .pf .clave button { position: absolute; right: 2px; top: 0; height: 100%; width: 36px; border: 0; background: none; color: #64748b; cursor: pointer; }
        .pf .rol { display: inline-block; background: #e4eef8; color: #0C1C3C; border-radius: 999px; padding: 2px 10px; font-size: 12px; font-weight: 600; margin-top: 6px; }
    </style>

    @php
        $avisos = [
            'profile-updated' => 'Datos guardados.',
            'password-updated' => 'Contraseña cambiada.',
            'foto-guardada' => 'Foto de perfil guardada.',
            'foto-quitada' => 'Foto de perfil quitada.',
        ];
    @endphp

    <div class="vt pf">
        <div class="barra">
            <div>
                <h1>Mi perfil</h1>
                <p class="sub">Su foto, sus datos y su contraseña.</p>
            </div>
        </div>

        @isset($avisos[session('status')])
            <div class="aviso ok" role="status">{{ $avisos[session('status')] }}</div>
        @endisset

        <section class="tarjeta foto">
            <span id="vista-previa"><x-avatar :usuario="$user" class="w-28 h-28 text-4xl shadow-md" /></span>
            <div>
                <b>{{ $user->name }}</b>
                <p class="sub">{{ $user->email }}</p>
                @foreach ($user->roles as $rol)
                    <span class="rol">{{ $rol->name }}</span>
                @endforeach

                <div class="acciones" style="margin-top:14px; align-items:center">
                    <form method="POST" action="{{ route('profile.foto.guardar') }}" enctype="multipart/form-data" id="form-foto">
                        @csrf
                        <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp" hidden>
                        <button type="button" class="btn principal" id="elegir-foto"><i class="fas fa-camera"></i> {{ $user->foto_perfil ? 'Cambiar foto' : 'Subir foto' }}</button>
                    </form>
                    @if ($user->foto_perfil)
                        <form method="POST" action="{{ route('profile.foto.quitar') }}" onsubmit="return confirm('¿Quitar su foto de perfil?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn">Quitar</button>
                        </form>
                    @endif
                </div>
                <p class="error" id="error-foto" role="alert">{{ $errors->first('foto') }}</p>
                <small class="sub">JPG, PNG o WEBP. Se recorta al centro en forma cuadrada.</small>
            </div>
        </section>

        <form method="POST" action="{{ route('profile.update') }}" class="tarjeta">
            @csrf
            @method('PATCH')
            <h2>Mis datos</h2>
            <p class="sub">El correo es también su usuario para entrar.{{ $user->hasRole('admin_ti') ? '' : ' Si necesita cambiarlo, solicítelo a TI.' }}</p>
            <div class="campos">
                <div class="campo">
                    <label for="name">Nombre</label>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name" class="@error('name') mal @enderror">
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="campo">
                    <label for="email">Correo electrónico</label>
                    <input id="email" name="email" type="email" value="{{ $user->hasRole('admin_ti') ? old('email', $user->email) : $user->email }}" @disabled(! $user->hasRole('admin_ti')) required maxlength="255" autocomplete="username" class="@error('email') mal @enderror">
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
            <button class="btn principal">Guardar datos</button>
        </form>

        <form method="POST" action="{{ route('password.update') }}" class="tarjeta" id="contrasena">
            @csrf
            @method('PUT')
            <h2>Cambiar contraseña</h2>
            <p class="sub">Use al menos 8 caracteres.</p>
            <div class="campos">
                @foreach ([
                    'current_password' => ['Contraseña actual', 'current-password'],
                    'password' => ['Contraseña nueva', 'new-password'],
                    'password_confirmation' => ['Repita la contraseña nueva', 'new-password'],
                ] as $campo => [$titulo, $autocompletar])
                    <div class="campo">
                        <label for="{{ $campo }}">{{ $titulo }}</label>
                        <div class="clave">
                            <input id="{{ $campo }}" name="{{ $campo }}" type="password" required autocomplete="{{ $autocompletar }}" class="{{ $errors->updatePassword->has($campo) ? 'mal' : '' }}">
                            <button type="button" aria-label="Mostrar {{ mb_strtolower($titulo) }}"><i class="fas fa-eye"></i></button>
                        </div>
                        @if ($errors->updatePassword->has($campo))
                            <p class="error">{{ $errors->updatePassword->first($campo) }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
            <button class="btn principal">Cambiar contraseña</button>
        </form>
    </div>

    <script>
        (() => {
            const entrada = document.getElementById('foto'), form = document.getElementById('form-foto');
            const error = document.getElementById('error-foto'), boton = document.getElementById('elegir-foto');
            boton.addEventListener('click', () => entrada.click());

            // Se reduce aquí antes de subirla: las fotos de celular pasan el límite de subida del servidor
            entrada.addEventListener('change', async () => {
                const archivo = entrada.files[0];
                if (!archivo) return;
                error.textContent = '';
                boton.disabled = true;
                try {
                    const imagen = await createImageBitmap(archivo);
                    const lado = Math.min(imagen.width, imagen.height), lienzo = document.createElement('canvas');
                    lienzo.width = lienzo.height = 600;
                    const c = lienzo.getContext('2d');
                    c.fillStyle = '#fff';
                    c.fillRect(0, 0, 600, 600);
                    c.drawImage(imagen, (imagen.width - lado) / 2, (imagen.height - lado) / 2, lado, lado, 0, 0, 600, 600);
                    const jpg = await new Promise(listo => lienzo.toBlob(listo, 'image/jpeg', .9));
                    const datos = new DataTransfer();
                    datos.items.add(new File([jpg], 'foto.jpg', { type: 'image/jpeg' }));
                    entrada.files = datos.files;
                    form.submit();
                } catch (e) {
                    entrada.value = '';
                    boton.disabled = false;
                    error.textContent = 'No se pudo leer la foto. Pruebe con una imagen JPG, PNG o WEBP.';
                }
            });

            document.querySelectorAll('.clave button').forEach(b => b.addEventListener('click', () => {
                const campo = b.previousElementSibling, ver = campo.type === 'password';
                campo.type = ver ? 'text' : 'password';
                b.firstElementChild.className = 'fas ' + (ver ? 'fa-eye-slash' : 'fa-eye');
            }));

            document.querySelector('.pf .mal')?.focus();
        })();
    </script>
</x-app-layout>

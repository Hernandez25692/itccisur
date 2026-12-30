<x-app-layout>
    @include('ventanilla.estilos')
    <div class="vt">
        <h1 style="margin-bottom:18px">{{ $receptor->exists ? 'Editar receptor' : 'Agregar receptor' }}</h1>

        @if ($errors->any())
            <div class="aviso error"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <form method="POST"
            action="{{ $receptor->exists ? route('ventanilla.receptores.update', $receptor) : route('ventanilla.receptores.store') }}">
            @csrf
            @if ($receptor->exists) @method('PUT') @endif

            <div class="campo">
                <label for="nombre">Nombre completo</label>
                <input id="nombre" name="nombre" maxlength="60" required value="{{ old('nombre', $receptor->nombre) }}">
                <small>Así sale impreso en el reporte, en mayúsculas.</small>
            </div>
            <div class="campo">
                <label for="alias">Nombre corto</label>
                <input id="alias" name="alias" maxlength="20" required value="{{ old('alias', $receptor->alias) }}">
                <small>Sale en la columna RECEPTOR y en las hojas de Excel. Ejemplo: KEVIN.</small>
            </div>
            <div class="campo">
                <label for="user_id">Usuario con el que ingresa</label>
                <select id="user_id" name="user_id">
                    <option value="">Sin vincular</option>
                    @foreach ($usuarios as $usuario)
                        <option value="{{ $usuario->id }}" @selected(old('user_id', $receptor->user_id) == $usuario->id)>
                            {{ $usuario->name }} ({{ $usuario->email }})</option>
                    @endforeach
                </select>
                <small>Solo aparecen usuarios con el rol <b>receptor</b> que no estén vinculados a otra persona.</small>
            </div>
            <div class="campo">
                <label><input type="checkbox" name="activo" value="1" @checked($errors->any() ? old('activo') : $receptor->activo)> Activo</label>
                <small>Al desactivarlo deja de ingresar y de salir en cierres nuevos; su historial se conserva.</small>
            </div>

            <button class="btn principal">Guardar</button>
            <a class="btn" href="{{ route('ventanilla.receptores.index') }}">Cancelar</a>
        </form>
    </div>
</x-app-layout>

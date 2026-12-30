<x-app-layout>
    @include('ventanilla.estilos')
    <div class="vt">
        <div class="barra">
            <div>
                <h1>Receptores de ventanilla</h1>
                <p class="sub">Cada receptor ve únicamente su propio control diario.</p>
            </div>
            <a class="btn principal" href="{{ route('ventanilla.receptores.create') }}"><i class="fas fa-plus"></i> Agregar receptor</a>
        </div>

        @if (session('success'))
            <div class="aviso ok">{{ session('success') }}</div>
        @endif

        <div class="tabla">
            <table>
                <thead><tr><th>Nombre en el reporte</th><th>Nombre corto</th><th>Usuario</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                    @foreach ($receptores as $receptor)
                        <tr>
                            <td>{{ $receptor->nombre }}</td>
                            <td>{{ $receptor->alias }}</td>
                            <td>{{ $receptor->user?->email ?? 'Sin vincular' }}</td>
                            <td>{{ $receptor->activo ? 'Activo' : 'Inactivo' }}</td>
                            <td class="num"><a class="btn" href="{{ route('ventanilla.receptores.edit', $receptor) }}">Editar</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>

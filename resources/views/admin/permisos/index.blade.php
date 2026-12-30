<x-app-layout>
    @include('ventanilla.estilos')
    <style>
        .pv .tabla { max-height: max(320px, calc(100vh - 370px)); overflow: auto; }
        .pv thead th { position: sticky; top: 0; z-index: 2; text-align: center; background: #0C1C3C; white-space: normal; padding: 8px 5px; font-size: 13px; line-height: 1.2; }
        .pv thead th small { display: block; font-weight: 400; opacity: .8; }
        .pv thead th:first-child, .pv tbody td:first-child { position: sticky; left: 0; z-index: 1; text-align: left; background: #fff; }
        .pv thead th:first-child { z-index: 3; background: #0C1C3C; }
        .pv tbody td:first-child { min-width: 210px; white-space: normal; border-right: 1px solid #e2e8f0; }
        .pv tbody td:first-child small { display: block; color: #64748b; }
        .pv tbody td { text-align: center; }
        .pv tbody tr:hover td { background: #f8fafc; }
        .pv tbody .seccion td { background: #e4eef8; font-weight: 700; color: #0C1C3C; text-align: left; }
        .pv td label { display: flex; justify-content: center; margin: 0; padding: 6px; cursor: pointer; }
        .pv input[type=checkbox] { width: 18px; height: 18px; accent-color: #0C1C3C; color: #0C1C3C; border-radius: 4px; cursor: pointer; }
        .pv input[type=checkbox]:disabled { opacity: .45; cursor: default; }
        .pv .pie { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-top: 14px; }
        @media (max-width: 640px) { .pv tbody td:first-child { min-width: 150px; } .pv tbody td:first-child small { display: none; } }
    </style>

    <form method="POST" action="{{ route('admin.permisos.update') }}" class="vt pv">
        @csrf
        @method('PUT')

        <div class="barra">
            <div>
                <h1>Permisos por vista</h1>
                <p class="sub">Marque qué roles pueden abrir cada vista. Lo que no esté marcado no sale en el menú ni abre por enlace directo.</p>
            </div>
        </div>

        @if (session('success'))
            <div class="aviso ok" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="aviso error" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="tabla">
            <table>
                <thead>
                    <tr>
                        <th>Vista</th>
                        <th>admin_ti<small>siempre</small></th>
                        @foreach ($roles as $rol)
                            <th>{!! str_replace('_', '_<wbr>', e($rol->name)) !!}<small>{{ $rol->users_count }} {{ $rol->users_count === 1 ? 'usuario' : 'usuarios' }}</small></th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($secciones as $seccion => $vistas)
                        <tr class="seccion"><td>{{ $seccion }}</td><td colspan="{{ $roles->count() + 1 }}"></td></tr>
                        @foreach ($vistas as $clave => $vista)
                            <tr>
                                <td>{{ $vista['titulo'] }}<small>{{ $vista['nota'] }}</small></td>
                                <td><label><input type="checkbox" checked disabled aria-label="{{ $vista['titulo'] }}: admin_ti"></label></td>
                                @foreach ($roles as $rol)
                                    <td><label><input type="checkbox" name="permisos[{{ $rol->id }}][]" value="{{ $clave }}"
                                        @checked($rol->permissions->contains('name', \App\Services\Vistas::PREFIJO . $clave))
                                        aria-label="{{ $vista['titulo'] }}: {{ $rol->name }}"></label></td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pie">
            <span class="sub" id="pendientes" role="status">Sin cambios por guardar.</span>
            <button class="btn principal" id="guardar"><i class="fas fa-save"></i> Guardar permisos</button>
        </div>
    </form>

    <script>
        (() => {
            const form = document.querySelector('.pv');
            const cambios = () => [...form.querySelectorAll('input[type=checkbox]')].filter(c => c.checked !== c.defaultChecked).length;
            form.addEventListener('change', () => {
                const n = cambios();
                document.getElementById('pendientes').textContent = n ? `${n} ${n === 1 ? 'cambio' : 'cambios'} por guardar.` : 'Sin cambios por guardar.';
            });
            let enviando = false;
            form.addEventListener('submit', () => enviando = true);
            window.addEventListener('beforeunload', e => { if (!enviando && cambios()) e.preventDefault(); });
        })();
    </script>
</x-app-layout>

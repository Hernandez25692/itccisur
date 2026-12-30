<x-app-layout>
    @include('ventanilla.estilos')
    @php
        $q = array_filter(['fecha' => $cierre->fecha->format('Y-m-d'), 'receptor' => $cierre->receptor?->id]);
        $lps = fn ($monto) => 'L ' . number_format($monto, 2);
    @endphp

    <div class="vt">
        <div class="barra">
            <div>
                <h1>{{ $config['titulo'] }}</h1>
                <p class="sub">{{ $cierre->receptor?->nombre ?? 'Consolidado de todos los receptores' }}</p>
            </div>
            <div class="acciones">
                <form method="GET" class="acciones">
                    <div>
                        <label for="fecha">{{ $config['fecha'] }}</label>
                        <input type="date" id="fecha" name="fecha" value="{{ $q['fecha'] }}" required onchange="this.form.submit()">
                    </div>
                    <div>
                        <label for="receptor">Receptor</label>
                        <select id="receptor" name="receptor" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            @foreach ($receptores as $r)
                                <option value="{{ $r->id }}" @selected($r->id === $cierre->receptor?->id)>{{ $r->alias }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
                <a class="btn" href="{{ route("ventanilla.{$tipo}.excel", $q) }}"><i class="fas fa-file-excel"></i> Excel</a>
                <a class="btn" href="{{ route("ventanilla.{$tipo}.pdf", $q) }}"><i class="fas fa-file-pdf"></i> PDF</a>
                <button type="button" class="btn principal" onclick="imprimirFormato(@js(route("ventanilla.{$tipo}.imprimir", $q)))">
                    <i class="fas fa-print"></i> Imprimir todo</button>
            </div>
        </div>

        <h2>Por receptor y código</h2>
        <div class="tabla">
            <table>
                <thead>
                    <tr>
                        <th>Receptor</th>
                        @foreach ($codigos as $codigo)<th class="num">{{ $codigo }}</th>@endforeach
                        <th class="num">Recibos</th><th class="num">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cierre->receptores as $receptor)
                        @php $propios = $cierre->ingresos->where('receptor_id', $receptor->id); @endphp
                        <tr>
                            <td>{{ $receptor->nombre }}</td>
                            @foreach ($codigos as $codigo)
                                @php $m = $cierre->memorizado($receptor, $codigo); @endphp
                                <td class="num">
                                    <button type="button" class="enlace" title="Imprimir {{ $receptor->alias }} - {{ $codigo }}"
                                        onclick="imprimirFormato(@js(route("ventanilla.{$tipo}.imprimir", ['fecha' => $q['fecha'], 'receptor' => $receptor->id, 'codigo' => $codigo])))">
                                        {{ $m->isEmpty() ? '—' : $m->count() . ' · ' . $lps($m->sum('subtotal')) }}</button>
                                </td>
                            @endforeach
                            <td class="num">{{ $propios->count() }}</td>
                            <td class="num">{{ $lps($propios->sum('subtotal')) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>TOTAL</td>
                        @foreach ($codigos as $codigo)
                            <td class="num">{{ $lps($cierre->ingresos->where('codigo', $codigo)->sum('subtotal')) }}</td>
                        @endforeach
                        <td class="num">{{ $cierre->ingresos->count() }}</td>
                        <td class="num">{{ $lps($cierre->total()) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p class="sub">Haga clic en un monto para imprimir ese memorizado.</p>

        <h2>{{ $tipo === 'retornos' ? 'Detalle de retornos' : 'Hoja1: detalle de ingresos' }}</h2>
        <div class="tabla">
            <table>
                <thead>
                    <tr>
                        <th>No.</th><th>No. Recibo</th><th>Código</th><th>Banco</th><th>Fecha de pago</th>
                        <th class="num">{{ $config['monto'] }}</th><th>Presentación</th><th>Receptor</th><th>Mes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cierre->ingresos as $i => $ingreso)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $ingreso->no_recibo }}</td>
                            <td>{{ $ingreso->codigo }}</td>
                            <td>{{ $ingreso->banco }}</td>
                            <td>{{ $ingreso->fecha_pago->format('d/m/Y') }}</td>
                            <td class="num">{{ $lps($ingreso->subtotal) }}</td>
                            <td>{{ $ingreso->presentacion }}</td>
                            <td>{{ $ingreso->receptor->alias }}</td>
                            <td>{{ $ingreso->fecha_pago->translatedFormat('F') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9">{{ $config['vacio'] }} en esta fecha.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @include('ventanilla.control.imprimir-script')
</x-app-layout>

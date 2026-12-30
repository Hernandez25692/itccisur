@php $l = $f['letra']; @endphp
@for ($p = 0; $p < $paginas; $p++)
    <div class="hoja {{ $ultimo && $p === $paginas - 1 ? 'ultima' : '' }}">
        <img src="{{ $logos['ip'] }}" style="{{ $logo($f['ip']) }}" alt="">
        <img src="{{ $logos['cas'] }}" style="{{ $logo($f['cas']) }}" alt="">
        <img src="{{ $logos['ccisur'] }}" style="{{ $logo($f['ccisur']) }}" alt="">

        <img src="{{ $logos['cuadro'] }}" style="{{ $logo($f['cuadro']) }}" alt="">
        <div class="c b" style="{{ $caja(...$f['cuadro'], letra: 1) }}"></div>
        @php
            [$letra, $grande] = $f['cuadro_letra'];
            $lineas = $f['cuadro_lineas'];
            $alto = count($lineas) * $letra * 1.22 + $grande * 1.22;
            $sube = ($f['cuadro'][1] + $f['cuadro'][3] - $alto) / 2;
        @endphp
        @foreach ($lineas as $k => $linea)
            {{ $rotulo('cal', $f['cuadro'][0], $sube + $k * $letra * 1.22, $f['cuadro'][2], $sube + ($k + 1) * $letra * 1.22, $letra, $linea) }}
        @endforeach
        {{ $rotulo('cal', $f['cuadro'][0], $sube + count($lineas) * $letra * 1.22, $f['cuadro'][2], $sube + $alto, $grande, $m['codigo']) }}

        {{ $rotulo('n', $x[0], $f['titulos'][0] - 6, $x[6], $f['titulos'][0] + 6, $l['titulo'], 'CONTRALORIA ADMINISTRATIVA DE INGRESOS') }}
        {{ $rotulo('n', $x[0], $f['titulos'][1] - 7, $x[6], $f['titulos'][1] + 7, $l['subtitulo'], 'REPORTE DE VENTANILLA') }}

        {{ $rotulo('n', $x[0], $y[0], $x[2], $y[1], $l['registro'], 'REGISTRO', 'b az') }}
        {{ $rotulo('n', $x[2], $y[0], $x[5], $y[1], $l['centro'], 'CENTRO ASOCIADO DEL SUR', 'b') }}
        {{ $rotulo('n', $x[5], $y[0], $x[6], $y[1], $l['fecha'], $cierre->fecha->format('d/m/Y'), 'b') }}
        {{ $rotulo('n', $x[0], $y[1], $x[3], $y[2], $l['nombre'], 'NOMBRE DEL RECEPTOR (A):', 'b az') }}
        {{ $rotulo('n', $x[3], $y[1], $x[6], $y[2], $ajustar($l['nombre'], $x[6] - $x[3], $m['receptor']->nombre), $m['receptor']->nombre, 'b') }}
        {{ $rotulo('n', $x[0], $y[2], $x[3], $y[3], $l['nombre'], 'FIRMA DEL RECEPTOR (A):', 'b az') }}
        {{ $rotulo('n', $x[3], $y[2], $x[6], $y[3], $l['nombre'], '', 'b') }}

        @foreach (['No. Recibo', 'Fecha de Pago', 'Banco', 'Sub total', 'PRESENTACION'] as $k => $titulo)
            <div class="c g" style="{{ $caja($x[$k + 1], $y[3], $x[$k + 2], $f['inicio'], $l['tabla']) }};text-align:center;font-weight:bold;border-top-color:#000">{{ $titulo }}</div>
        @endforeach
        {{ $rotulo('cam', $x[0], $y[3], $x[1], $f['inicio'], $l['tabla'], 'No.', 'b az') }}

        {{-- Solo las filas con registro; sin registros, una sola con el aviso --}}
        @for ($n = 0; $n < min($f['filas'], max(1, $m['ingresos']->count() - $p * $f['filas'])); $n++)
            @php
                $numero = $p * $f['filas'] + $n;
                $ingreso = $m['ingresos'][$numero] ?? null;
                $y1 = $f['inicio'] + $n * $f['alto'];
                $y2 = $y1 + $f['alto'];
                $celda = fn ($k, $alinear) => $caja($x[$k], $y1, $x[$k + 1], $y2, $l['tabla'], 3) . ";text-align:{$alinear};padding:0 3pt";
            @endphp
            @if ($ingreso)
                <div class="c g" style="{{ $celda(1, $f['alinear'][0]) }}">{{ $ingreso->no_recibo }}</div>
                <div class="c g" style="{{ $celda(2, $f['alinear'][1]) }}">{{ $ingreso->fecha_pago->format('d/m/Y') }}</div>
                <div class="c g" style="{{ $celda(3, $f['alinear'][2]) }}">{{ $ingreso->banco }}</div>
                <div class="c g" style="{{ $celda(4, 'right') }}">{{ number_format($ingreso->subtotal, 2) }}</div>
                <div class="c" style="{{ $caja($x[4] + 6, $y1, $x[4] + 20, $y2, $l['tabla']) }}">L</div>
                <div class="c g" style="{{ $celda(5, $f['alinear'][3]) }}">{{ $ingreso->presentacion }}</div>
            @else
                @for ($k = 1; $k < 5; $k++)
                    <div class="c g" style="{{ $celda($k, 'center') }}"></div>
                @endfor
                <div class="c g" style="{{ $caja($x[5], $y1, $x[6], $y2, $l['tabla']) }};text-align:center">NO HUBO INGRESOS</div>
            @endif
            <div class="c b az no" style="{{ $caja($x[0], $y1, $x[1], $y2, $l['numero']) }}">{{ $ingreso ? $numero + 1 : '' }}</div>
        @endfor
    </div>
@endfor

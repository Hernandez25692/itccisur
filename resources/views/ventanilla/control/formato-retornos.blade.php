@for ($p = 0; $p < $paginas; $p++)
    <div class="hoja {{ $ultimo && $p === $paginas - 1 ? 'ultima' : '' }}">
        <img src="{{ $logos['ip'] }}" style="{{ $logo($f['ip']) }}" alt="">
        <img src="{{ $logos['cas'] }}" style="{{ $logo($f['cas']) }}" alt="">
        <img src="{{ $logos['ccisur'] }}" style="{{ $logo($f['ccisur']) }}" alt="">

        @php
            [$cx1, $cy1, $cx2, $cy2] = $f['cuadro'];
            $e = $f['escala'];
            $enc = $f['py']($f['encabezado']);
        @endphp
        <img src="{{ $logos['cuadro'] }}" style="{{ $logo($f['cuadro']) }}" alt="">
        <div class="c b" style="{{ $caja($cx1, $cy1, $cx2, $cy2, 1) }};border-color:#4a7ebb"></div>
        {{ $rotulo('n', $cx1, $cy1 + 15 * $e, $cx2, $cy1 + 31 * $e, 9.6 * $e, 'RETORNOS') }}
        {{ $rotulo('n', $cx1, $cy1 + 35 * $e, $cx2, $cy1 + 73 * $e, (strlen($m['codigo']) > 3 ? 18.5 : 27.7) * $e, $m['codigo']) }}

        {{ $rotulo('n', $x[0], $f['titulos'][0], $x[5], $f['titulos'][1], 9.3 * $e, 'CONTRALORIA ADMINISTRATIVA DE INGRESOS') }}
        {{ $rotulo('n', $x[0], $f['titulos'][2], $x[5], $f['titulos'][3], 12.3 * $e, 'REPORTE DE VENTANILLA') }}

        {{ $rotulo('n', $x[0], $y[0], $x[2], $y[1], 10.8 * $e, 'REGISTRO', 'b az') }}
        {{ $rotulo('n', $x[2], $y[0], $x[5], $y[1], 8.5 * $e, 'CENTRO ASOCIADOS DEL SUR CHOLUTECA', 'b') }}
        {{ $rotulo('n', $x[5], $y[0], $x[6], $y[1], 12.3 * $e, $cierre->fecha->format('j/n/y'), 'b') }}
        {{ $rotulo('n', $x[0], $y[1], $x[4], $y[2], 9.3 * $e, 'NOMBRE DEL RECEPTOR (A):', 'b az') }}
        {{ $rotulo('n', $x[4], $y[1], $x[6], $y[2], $ajustar(8.5 * $e, $x[6] - $x[4], $m['receptor']->nombre), $m['receptor']->nombre, 'b') }}
        {{ $rotulo('n', $x[0], $y[2], $x[4], $y[3], 9.3 * $e, 'FIRMA DEL RECEPTOR (A):', 'b az') }}
        {{ $rotulo('n', $x[4], $y[2], $x[6], $y[3], 8.5 * $e, '', 'b') }}

        @foreach (['No.', '', 'FECHA DE PAGO', 'BANCO RECAUDADOR', 'VALOR PAGADO', 'NUMERO DE PRESENTACION'] as $k => $titulo)
            {{ $rotulo('cam', $x[$k], $enc, $x[$k + 1], $f['inicio'], 8.5 * $e, $titulo, 'b az') }}
        @endforeach
        {{ $rotulo('cam', $x[1], $enc, $x[2], $enc + 10.6 * $e, 8.5 * $e, 'No. RECIBO') }}
        {{ $rotulo('cam', $x[1], $enc + 10.6 * $e, $x[2], $f['inicio'], 8.5 * $e, 'DE PAGO') }}

        {{-- Solo las filas con registro; sin registros, una sola con el aviso --}}
        @for ($n = 0; $n < min($f['filas'], max(1, $m['ingresos']->count() - $p * $f['filas'])); $n++)
            @php
                $numero = $p * $f['filas'] + $n;
                $retorno = $m['ingresos'][$numero] ?? null;
                $y1 = $f['inicio'] + $n * $f['alto'];
                $celdas = $retorno
                    ? [$numero + 1, $retorno->no_recibo, $retorno->fecha_pago->format('d/m/Y'), $retorno->banco, number_format($retorno->subtotal, 2), $retorno->presentacion]
                    : ['', '', '', '', '', 'NO HUBO INGRESO'];
            @endphp
            @foreach ($celdas as $k => $valor)
                <div class="c b {{ $k ? '' : 'az' }}" style="{{ $caja($x[$k], $y1, $x[$k + 1], $y1 + $f['alto'], $f['letra']['tabla']) }};text-align:center">{{ $valor }}</div>
            @endforeach
        @endfor
    </div>
@endfor

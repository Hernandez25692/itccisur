{{-- Una sola vista para imprimir (navegador) y para el PDF (dompdf). Todo va en puntos sobre
     hoja carta y con posición fija, para que salga igual que el Excel original en ambos. --}}
@php
    $img = fn ($n) => 'data:image/png;base64,' . base64_encode(file_get_contents(resource_path("plantillas/" . ($cierre->tipo === 'retornos' ? 'retornos' : 'cierre_diario') . "/media/{$n}.png")));
    $logos = [
        'ip' => $img('ip'), 'cas' => $img('cas'), 'cuadro' => $img('degradado'),
        'ccisur' => $img($cierre->tipo === 'retornos' ? 'ccisur' : 'ccisur-recortado'),
    ];

    $fuentes = [];
    if ($pdf) {
        foreach (['Arial Black' => 'ariblk.ttf', 'Cambria' => 'cambriab.ttf', 'Calibri' => 'calibrib.ttf'] as $familia => $archivo) {
            $ruta = config('ventanilla.fuentes') . '/' . $archivo;
            if (is_file($ruta)) {
                $fuentes[$familia] = 'file://' . str_replace('\\', '/', $ruta);
            }
        }
    }

    $porHoja = 46;

    // El formato se amplía hasta ocupar el ancho de la hoja carta (márgenes de 24pt a los lados y 30pt
    // arriba y abajo). Las filas bajan de alto, hasta 11pt, si con eso caben en menos páginas.
    $ampliar = function (array $f, int $registros) {
        $escala = 564 / (end($f['x']) - $f['x'][0]);
        $tope = min($f['ip'][1], $f['cas'][1], $f['ccisur'][1], $f['cuadro'][1]);
        $px = fn ($v) => 24 + ($v - $f['x'][0]) * $escala;
        $py = fn ($v) => 30 + ($v - $tope) * $escala;

        $g = ['escala' => $escala, 'px' => $px, 'py' => $py, 'inicio' => $py($f['inicio'])];
        $g['x'] = array_map($px, $f['x']);
        foreach (['y', 'titulos'] as $k) {
            $g[$k] = array_map($py, $f[$k]);
        }
        foreach (['ip', 'cas', 'ccisur', 'cuadro'] as $k) {
            $g[$k] = [$px($f[$k][0]), $py($f[$k][1]), $px($f[$k][2]), $py($f[$k][3])];
        }
        foreach (['letra', 'cuadro_letra'] as $k) {
            $g[$k] = array_map(fn ($v) => $v * $escala, $f[$k] ?? []);
        }

        $libre = 762 - $g['inicio'];
        $paginas = max(1, (int) ceil($registros / floor($libre / 11)));
        $g['filas'] = max((int) floor($libre / ($f['alto'] * $escala)), (int) ceil($registros / $paginas));
        $g['alto'] = min($f['alto'] * $escala, $libre / $g['filas']);
        $g['letra']['tabla'] = min($g['letra']['tabla'], $g['alto'] * .8);
        $g['letra']['numero'] = min($g['letra']['numero'] ?? 99, $g['alto'] * .8);

        return $g + $f;
    };

    // Caja con borde. Las vecinas comparten línea (.6pt centrados). dompdf no conoce box-sizing,
    // así que ancho y alto son los del contenido: sin borde ni relleno lateral.
    $caja = fn ($x1, $y1, $x2, $y2, $letra, $relleno = 0) => sprintf('left:%.2Fpt;top:%.2Fpt;width:%.2Fpt;height:%.2Fpt;line-height:%.2Fpt;font-size:%.2Fpt',
        $x1 - .3, $y1 - .3, $x2 - $x1 - .6 - 2 * $relleno, $y2 - $y1 - .6, $y2 - $y1 - .6, $letra);
    $logo = fn ($b) => sprintf('left:%.2Fpt;top:%.2Fpt;width:%.2Fpt;height:%.2Fpt', $b[0], $b[1], $b[2] - $b[0], $b[3] - $b[1]);

    // Texto centrado en una caja con las fuentes del formato. Va aparte de la caja porque dompdf
    // baja las fuentes incrustadas: "centro" es cuánto sube el texto, en proporción a su tamaño.
    $centro = ['n' => isset($fuentes['Arial Black']) ? .883 : .53, 'cal' => isset($fuentes['Calibri']) ? .756 : .45, 'cam' => isset($fuentes['Cambria']) ? .70 : .5];
    $rotulo = fn ($fuente, $x1, $y1, $x2, $y2, $letra, $texto, $fondo = '') => new \Illuminate\Support\HtmlString(
        ($fondo ? "<div class=\"c {$fondo}\" style=\"{$caja($x1, $y1, $x2, $y2, 1)}\"></div>" : '')
        . sprintf('<div class="t %s" style="left:%.2Fpt;top:%.2Fpt;width:%.2Fpt;font-size:%.2Fpt">%s</div>',
            $fuente, $x1, ($y1 + $y2) / 2 - $letra * $centro[$fuente], $x2 - $x1, $letra, e($texto))
    );

    // Un nombre muy largo se reduce para que no se salga de su casilla
    $ajustar = fn ($letra, $ancho, $texto) => min($letra, $ancho / max(1, mb_strlen($texto) * .78));
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>{{ pathinfo($cierre->nombreArchivo('pdf'), PATHINFO_FILENAME) }}</title>
    <style>
        @foreach ($fuentes as $familia => $ruta)
            @font-face { font-family: '{{ $familia }}'; src: url('{{ $ruta }}') format('truetype'); font-weight: normal; font-style: normal; }
        @endforeach

        @page { size: letter portrait; margin: 0; }
        html, body { margin: 0; padding: 0; color: #000; font-family: Arial, Helvetica, sans-serif;
            -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .hoja { position: relative; width: 612pt; height: 791pt; overflow: hidden; page-break-after: always; }
        .hoja.ultima { page-break-after: auto; }
        .c { position: absolute; white-space: nowrap; overflow: hidden; }
        .t { position: absolute; white-space: nowrap; line-height: 1; }
        .n { font-family: 'Arial Black', Arial, Helvetica, sans-serif; text-align: center; }
        .az { background: #dce6f1; }
        .b { border: .6pt solid #000; }
        .g { border: .6pt solid #999; }
        .no { font-family: SimSun, 'Times New Roman', Times, serif; text-align: center; }
        .cal { font-family: Calibri, Arial, Helvetica, sans-serif; font-weight: {{ isset($fuentes['Calibri']) ? 'normal' : 'bold' }}; text-align: center; }
        .cam { font-family: Cambria, 'Times New Roman', Times, serif; font-weight: {{ isset($fuentes['Cambria']) ? 'normal' : 'bold' }}; text-align: center; }
        img { position: absolute; }
        table.h1 { position: absolute; left: 18pt; top: 50pt; width: 576pt; border-collapse: collapse; font-size: 7pt; }
        table.h1 td, table.h1 th { border: .6pt solid #000; height: 14pt; padding: 0 2pt; text-align: center; white-space: nowrap; overflow: hidden; line-height: 9pt; }
        table.h1 th { background: #2e75b6; color: #fff; }
        table.h1 .sin { border: none; }
        @if ($pdf)
            .hoja { height: 780pt; }
        @else
            @media screen {
                body { background: #64748b; }
                .hoja { background: #fff; margin: 12pt auto; }
            }
        @endif
    </style>
</head>

<body>
    @if ($conHoja1)
        @php $hojas = $cierre->ingresos->chunk($porHoja); $hojas = $hojas->isEmpty() ? collect([collect()]) : $hojas; @endphp
        @foreach ($hojas as $filas)
            <div class="hoja {{ $loop->last && $memorizados->isEmpty() ? 'ultima' : '' }}">
                <table class="h1">
                    <tr>
                        <td class="sin"></td>
                        <td class="sin"></td>
                        <td class="sin"></td>
                        <td class="sin" style="text-align:right"><b>FECHA DE CORTE:</b></td>
                        <td style="background:#ff0; color:#00f; border:1.2pt solid #000"><b>{{ $cierre->fecha->format('d/m/Y') }}</b></td>
                        <td class="sin"></td>
                        <td class="sin"></td>
                        <td class="sin"></td>
                        <td class="sin"></td>
                        <td class="sin"></td>
                        <td class="sin"></td>
                    </tr>
                    <tr>
                        @foreach (['No.' => 22, 'No. Recibo' => 46, 'CODIGO' => 38, 'Banco' => 74, 'Fecha de Pago' => 58, 'Sub total' => 52, 'TOTAL' => 52, 'PRESENTACION' => 60, 'RECEPTOR' => 48, 'RETORNO' => 38, 'MES' => 44] as $titulo => $ancho)
                            <th style="width:{{ $ancho }}pt">{{ $titulo }}</th>
                        @endforeach
                    </tr>
                    @foreach ($filas as $i => $ingreso)
                        <tr>
                            <td><b>{{ $i + 1 }}</b></td>
                            <td>{{ $ingreso->no_recibo }}</td>
                            <td>{{ $ingreso->codigo }}</td>
                            <td>{{ $ingreso->banco }}</td>
                            <td>{{ $ingreso->fecha_pago->format('d/m/Y') }}</td>
                            <td style="text-align:right">L {{ number_format($ingreso->subtotal, 2) }}</td>
                            <td></td>
                            <td>{{ $ingreso->presentacion }}</td>
                            <td>{{ $ingreso->receptor->alias }}</td>
                            <td></td>
                            <td>{{ $ingreso->fecha_pago->translatedFormat('F') }}</td>
                        </tr>
                    @endforeach
                    @if ($loop->last)
                        <tr>
                            <td colspan="5"><b>TOTAL</b></td>
                            <td></td>
                            <td style="text-align:right"><b>L {{ number_format($cierre->total(), 2) }}</b></td>
                        </tr>
                    @endif
                </table>
            </div>
        @endforeach
    @endif

    @foreach ($memorizados as $m)
        @php
            $ultimo = $loop->last;
            $f = $cierre->tipo === 'retornos'
                ? config('ventanilla.impresion_retornos')
                : config('ventanilla.impresion.' . config("ventanilla.tipos.ingresos.codigos.{$m['codigo']}"));
            $f = $ampliar($f, $m['ingresos']->count());
            [$x, $y] = [$f['x'], $f['y']];
            $paginas = max(1, (int) ceil($m['ingresos']->count() / $f['filas']));
        @endphp

        @include($cierre->tipo === 'retornos' ? 'ventanilla.control.formato-retornos' : 'ventanilla.control.formato-ingresos')
    @endforeach

    @unless ($pdf)
        <script>
            window.addEventListener('load', () => (document.fonts?.ready ?? Promise.resolve()).then(() => window.print()));
        </script>
    @endunless
</body>

</html>

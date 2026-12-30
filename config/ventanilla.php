<?php

/*
| Control diario de ventanilla (cierre de recepción CAS).
|
| "formato" es la hoja del Excel original de la que cada código toma su aspecto
| (resources/plantillas/cierre_diario). 12118 y 12121 no tenían hoja vigente y usan la del 101.
*/

return [

    // La clave es también la relación en Receptor y el prefijo de las rutas
    'tipos' => [
        'ingresos' => [
            'modelo' => App\Models\Ventanilla\Ingreso::class,
            'titulo' => 'Control diario de ventanilla',
            'fecha' => 'Fecha de corte',
            'monto' => 'Sub total',
            'vacio' => 'Sin ingresos',
            'archivo' => 'CIERRE DIARIO RECEPCION CAS',
            // código afectado => formato. Para agregar otro código basta una línea más.
            'codigos' => [
                '100' => '100',
                '101' => '101',
                '108' => '108',
                '12118' => '101',
                '12121' => '101',
            ],
        ],
        'retornos' => [
            'modelo' => App\Models\Ventanilla\Retorno::class,
            'titulo' => 'Retornos de ventanilla',
            'fecha' => 'Fecha del reporte',
            'monto' => 'Valor pagado',
            'vacio' => 'Sin retornos',
            'archivo' => 'REPORTE DIARIO RETORNOS DE VENTANILLA',
            // Todos con el formato de la hoja RETORNOS_100, la única vigente del archivo original
            'codigos' => ['100' => 'retornos', '101' => 'retornos', '108' => 'retornos', '12118' => 'retornos'],
        ],
    ],

    'bancos' => [
        'OCCIDENTE', 'ATLANTIDA', 'FICOHSA', 'LAFISE', 'BAC HONDURAS', 'DAVIVIENDA', 'BANPAIS',
        'BANRURAL', 'BANHCAFE', 'CUSCATLAN', 'PROMERICA', 'FICENSA', 'DE LOS TRABAJADORES',
    ],

    /*
    | Medidas en puntos sobre hoja carta, tomadas de la impresión del Excel original.
    | Al imprimir se amplían en proporción hasta ocupar el ancho de la hoja (control/documento).
    | x: bordes de las columnas No. | Recibo | Fecha | Banco | Sub total | Presentación
    | y: bordes de Registro | Nombre | Firma | encabezado de la tabla
    | letra: título 2, registro, centro, fecha, nombre, tabla, número de fila
    */
    'impresion' => [
        '100' => [
            'x' => [23.7, 45.4, 96.4, 155.5, 214.2, 264.9, 333.8],
            'y' => [130.8, 147.6, 160.7, 174.9],
            'inicio' => 183.4, 'alto' => 8.5,
            'titulos' => [114.2, 124.3],
            'letra' => ['titulo' => 6.6, 'subtitulo' => 6.6, 'registro' => 6.6, 'centro' => 6.6, 'fecha' => 7.7, 'nombre' => 6.6, 'tabla' => 6.6, 'numero' => 6.6],
            'ip' => [32.8, 63.1, 79.2, 101.9],
            'cas' => [93.1, 62.0, 144.1, 90.8],
            'ccisur' => [142.1, 64.1, 246.8, 94.1],
            'cuadro' => [257.3, 55.7, 333.3, 106.7],
            'cuadro_letra' => [9.9, 15.4], 'cuadro_lineas' => ['CODIGO', 'AFECTADO'],
            'alinear' => ['center', 'center', 'center', 'right'],
        ],
        '101' => [
            'x' => [23.6, 47.1, 102.5, 161.9, 218.6, 263.9, 328.3],
            'y' => [137.8, 154.6, 167.7, 181.9],
            'inicio' => 189.8, 'alto' => 8.5,
            'titulos' => [112.0, 123.6],
            'letra' => ['titulo' => 6.6, 'subtitulo' => 8.8, 'registro' => 7.7, 'centro' => 6.1, 'fecha' => 7.7, 'nombre' => 6.6, 'tabla' => 6.1, 'numero' => 6.6],
            'ip' => [35.6, 62.8, 82.1, 102.6],
            'cas' => [94.8, 62.0, 150.2, 92.7],
            'ccisur' => [148.1, 63.5, 251.2, 96.0],
            'cuadro' => [245.3, 57.3, 327.9, 103.8],
            'cuadro_letra' => [9.9, 15.4], 'cuadro_lineas' => ['CODIGO AFECTADO'],
            'alinear' => ['center', 'center', 'center', 'center'],
        ],
        '108' => [
            'x' => [23.7, 46.3, 99.1, 157.2, 211.5, 256.7, 323.5],
            'y' => [140.9, 158.3, 171.9, 186.7],
            'inicio' => 194.9, 'alto' => 8.81,
            'titulos' => [114.1, 126.3],
            'letra' => ['titulo' => 6.9, 'subtitulo' => 9.1, 'registro' => 8.0, 'centro' => 6.3, 'fecha' => 8.0, 'nombre' => 6.9, 'tabla' => 6.3, 'numero' => 6.9],
            'ip' => [35.1, 58.7, 83.3, 99.7],
            'cas' => [95.8, 62.2, 148.6, 94.2],
            'ccisur' => [146.4, 63.9, 245.3, 97.5],
            'cuadro' => [239.2, 57.4, 323.0, 106.0],
            'cuadro_letra' => [10.25, 15.95], 'cuadro_lineas' => ['CODIGO', 'AFECTADO'],
            'alinear' => ['right', 'right', 'left', 'right'],
        ],
    ],

    // Igual que arriba, para la hoja de retornos (columnas No. | Recibo | Fecha | Banco | Valor | Presentación)
    'impresion_retornos' => [
        'x' => [58.5, 85.8, 182.1, 257.3, 353.7, 424.2, 559.0],
        'y' => [196.0, 223.5, 249.4, 275.3],
        'encabezado' => 282.6, 'inicio' => 303.8, 'alto' => 16.0,
        'titulos' => [156, 168.6, 169.6, 185.6], 'letra' => ['tabla' => 9.3],
        'ip' => [90.5, 103.0, 170.9, 144.4],
        'cas' => [188.8, 102.0, 270.4, 145.6],
        'ccisur' => [280.9, 82.4, 423.0, 181.6],
        'cuadro' => [431.0, 97.0, 503.8, 188.5],
    ],

    // Carpeta con ariblk.ttf, calibrib.ttf y cambriab.ttf para el PDF. No van en el repositorio (son de
    // Microsoft): en el servidor Linux se copian a mano. Si falta alguna, dompdf usa una parecida.
    'fuentes' => env('VENTANILLA_FUENTES', PHP_OS_FAMILY === 'Windows' ? 'C:/Windows/Fonts' : storage_path('app/private/fuentes')),
];

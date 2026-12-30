<?php

namespace App\Services\Ventanilla;

use App\Models\Ventanilla\Ingreso;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

/**
 * Arma el .xlsx sobre las hojas del archivo original (resources/plantillas).
 * Se escribe el XML directamente porque las librerías de Excel pierden el recuadro
 * "CODIGO AFECTADO", que es una figura y no una celda.
 */
class CierreExcel
{
    private const NS_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const NS_PKG = 'http://schemas.openxmlformats.org/package/2006/relationships';

    private const CABECERA = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";

    // Posición de cada estilo en styles.xml, por columna
    private const ESTILOS = [
        '100' => ['B' => 15, 'C' => 16, 'D' => 16, 'E' => 17, 'F' => 16, 'G' => 18, 'H' => 72],
        '101' => ['B' => 15, 'C' => 33, 'D' => 33, 'E' => 34, 'F' => 33, 'G' => 35, 'H' => 73],
        '108' => ['B' => 15, 'C' => 40, 'D' => 40, 'E' => 41, 'F' => 40, 'G' => 42, 'H' => 74],
        // Última fila: la misma, con línea inferior
        'ultima-100' => ['B' => 15, 'C' => 61, 'D' => 61, 'E' => 62, 'F' => 61, 'G' => 63, 'H' => 75],
        'ultima-101' => ['B' => 15, 'C' => 65, 'D' => 65, 'E' => 66, 'F' => 65, 'G' => 67, 'H' => 76],
        'ultima-108' => ['B' => 15, 'C' => 68, 'D' => 68, 'E' => 69, 'F' => 68, 'G' => 70, 'H' => 77],
        'retornos' => ['B' => 13, 'C' => 14, 'D' => 15, 'E' => 14, 'F' => 16, 'G' => 14],
        'hoja1' => ['A' => 50, 'B' => 51, 'C' => 51, 'D' => 51, 'E' => 52, 'F' => 53, 'G' => 53, 'H' => 54, 'I' => 55, 'J' => 56, 'K' => 56],
        'total' => ['A' => 57, 'B' => 57, 'C' => 57, 'D' => 57, 'E' => 58, 'F' => 59, 'G' => 60],
    ];

    private string $carpeta;

    /** @return string contenido binario del archivo */
    public function generar(CierreDiario $cierre): string
    {
        $this->carpeta = $cierre->tipo === 'retornos' ? 'retornos' : 'cierre_diario';
        $ruta = tempnam(sys_get_temp_dir(), 'cierre');
        $zip = new ZipArchive;

        if ($zip->open($ruta, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el archivo de Excel.');
        }

        try {
            $this->escribir($zip, $cierre);
            $zip->close();

            return file_get_contents($ruta);
        } finally {
            @unlink($ruta);
        }
    }

    private function escribir(ZipArchive $zip, CierreDiario $cierre): void
    {
        $retornos = $cierre->tipo === 'retornos';
        $hojas = $retornos ? [] : [['nombre' => 'Hoja1', 'xml' => $this->hoja1($cierre)]];
        $nombres = '';

        if (! $retornos) {
            $nombres = '<definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">Hoja1!$A$2:$K$'
                .max(3, 2 + $cierre->ingresos->count()).'</definedName>'
                .'<definedName name="_xlnm.Print_Titles" localSheetId="0">Hoja1!$1:$2</definedName>';
        }

        foreach ($cierre->memorizados() as $m) {
            $alias = mb_convert_case($m['receptor']->alias, MB_CASE_TITLE);
            $nombre = match (true) {
                ! $retornos => "{$alias} -{$m['codigo']}",
                $cierre->receptor !== null => "RETORNOS_{$m['codigo']}",
                default => "{$alias} RET_{$m['codigo']}",
            };
            $i = count($hojas);

            $hojas[] = ['nombre' => $nombre] + ($retornos
                ? $this->retornos($m, $cierre->fecha)
                : $this->memorizado($m, config("ventanilla.tipos.ingresos.codigos.{$m['codigo']}"), $cierre->fecha));

            // Se imprime hasta el último registro. El encabezado se repite solo si hay varias páginas:
            // Excel lo cuenta al ajustar y reduciría de más las que caben en una.
            [$encabezado, $columna] = $retornos ? [16, 'G'] : [18, 'H'];
            $ultima = $encabezado + max(1, $m['ingresos']->count());
            $ref = "'".$this->esc($nombre)."'!";
            $nombres .= "<definedName name=\"_xlnm.Print_Area\" localSheetId=\"{$i}\">{$ref}\$A\$1:\${$columna}\${$ultima}</definedName>";
            if (! $this->cabeEnUna($m['ingresos'])) {
                $nombres .= "<definedName name=\"_xlnm.Print_Titles\" localSheetId=\"{$i}\">{$ref}\$1:\${$encabezado}</definedName>";
            }
        }

        $tipos = $listado = $relaciones = '';

        foreach ($hojas as $i => $hoja) {
            $n = $i + 1;
            $zip->addFromString("xl/worksheets/sheet{$n}.xml", $hoja['xml']);
            $listado .= '<sheet name="'.$this->esc($hoja['nombre'])."\" sheetId=\"{$n}\" r:id=\"rId{$n}\"/>";
            $relaciones .= $this->relacion("rId{$n}", 'worksheet', "worksheets/sheet{$n}.xml");
            $tipos .= "<Override PartName=\"/xl/worksheets/sheet{$n}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";

            if (isset($hoja['dibujo'])) {
                $zip->addFromString("xl/drawings/drawing{$n}.xml", $hoja['dibujo']);
                $zip->addFromString("xl/drawings/_rels/drawing{$n}.xml.rels", $this->relaciones(
                    $this->relacion($retornos ? 'rId2' : 'rId1', 'image', '../media/ccisur.png')
                    .$this->relacion($retornos ? 'rId1' : 'rId2', 'image', '../media/cas.png')
                    .$this->relacion('rId3', 'image', '../media/ip.png')
                ));
                $zip->addFromString("xl/worksheets/_rels/sheet{$n}.xml.rels", $this->relaciones(
                    $this->relacion('rId1', 'drawing', "../drawings/drawing{$n}.xml")
                ));
                $tipos .= "<Override PartName=\"/xl/drawings/drawing{$n}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.drawing+xml\"/>";
            }
        }

        $total = count($hojas);
        $zip->addFromString('[Content_Types].xml', self::CABECERA
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/xl/theme/theme1.xml" ContentType="application/vnd.openxmlformats-officedocument.theme+xml"/>'
            .$tipos.'</Types>');
        $zip->addFromString('_rels/.rels', $this->relaciones($this->relacion('rId1', 'officeDocument', 'xl/workbook.xml')));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->relaciones(
            $relaciones
            .$this->relacion('rId'.($total + 1), 'styles', 'styles.xml')
            .$this->relacion('rId'.($total + 2), 'theme', 'theme/theme1.xml')
        ));
        $zip->addFromString('xl/workbook.xml', self::CABECERA
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="'.self::NS_REL.'">'
            ."<sheets>{$listado}</sheets><definedNames>{$nombres}</definedNames><calcPr calcId=\"191029\" fullCalcOnLoad=\"1\"/></workbook>");
        $zip->addFromString('xl/styles.xml', $this->plantilla('styles.xml'));
        $zip->addFromString('xl/theme/theme1.xml', $this->plantilla('theme1.xml'));

        foreach (['ip', 'cas', 'ccisur'] as $logo) {
            $zip->addFromString("xl/media/{$logo}.png", $this->plantilla("media/{$logo}.png"));
        }
    }

    private function hoja1(CierreDiario $cierre): string
    {
        $filas = '';
        $r = 2;

        foreach ($cierre->ingresos as $i => $ingreso) {
            $r++;
            $filas .= "<row r=\"{$r}\">".$this->celdas($r, self::ESTILOS['hoja1'], [
                'A' => $i + 1,
                'B' => $this->texto($ingreso->no_recibo),
                'C' => $this->texto($ingreso->codigo),
                'D' => $ingreso->banco,
                'E' => $this->serie($ingreso->fecha_pago),
                'F' => (float) $ingreso->subtotal,
                'H' => $this->texto($ingreso->presentacion),
                'I' => $ingreso->receptor->alias,
                'K' => $ingreso->fecha_pago->translatedFormat('F'),
            ]).'</row>';
        }

        $ultima = max(3, $r);
        $t = $ultima + 1;
        $filas .= "<row r=\"{$t}\">".strtr($this->celdas($t, self::ESTILOS['total'], ['A' => 'TOTAL', 'G' => 0]), [
            '<v>0</v>' => "<f>SUM(F3:F{$ultima})</f><v>{$cierre->total()}</v>",
        ]).'</row>';

        return strtr($this->plantilla('hoja1.xml'), [
            '{{FECHA}}' => $this->serie($cierre->fecha),
            '{{FILAS}}' => $filas,
            '{{FILTRO}}' => "<autoFilter ref=\"A2:K{$ultima}\"/>",
            '{{COMBINAR}}' => "<mergeCells count=\"1\"><mergeCell ref=\"A{$t}:E{$t}\"/></mergeCells>",
        ]);
    }

    /** @return array{xml: string, dibujo: string} */
    private function memorizado(array $m, string $formato, CarbonInterface $fecha): array
    {
        $ultima = $m['ingresos']->count() - 1;

        $filas = $this->filas($m['ingresos'], 18, $this->alto($m['ingresos'], 15.6, 13.8, 500), fn (?Ingreso $ingreso, int $i) => [
            self::ESTILOS[$i >= $ultima ? "ultima-{$formato}" : $formato],
            $ingreso ? [
                'B' => $i + 1,
                'D' => $this->texto($ingreso->no_recibo),
                'E' => $this->serie($ingreso->fecha_pago),
                'F' => $ingreso->banco,
                'G' => (float) $ingreso->subtotal,
                'H' => $this->texto($ingreso->presentacion),
            ] : ['H' => 'NO HUBO INGRESOS'],
        ]);

        return [
            'xml' => $this->hoja("hoja-{$formato}.xml", $m, $fecha, $filas),
            'dibujo' => strtr($this->plantilla("dibujo-{$formato}.xml"), ['{{CODIGO}}' => $this->esc($m['codigo'])]),
        ];
    }

    /** @return array{xml: string, dibujo: string} */
    private function retornos(array $m, CarbonInterface $fecha): array
    {
        $filas = $this->filas($m['ingresos'], 16, $this->alto($m['ingresos'], 21, 17, 540), fn (?Ingreso $retorno, int $i) => [
            self::ESTILOS['retornos'],
            $retorno ? [
                'B' => $i + 1,
                'C' => $this->texto($retorno->no_recibo),
                'D' => $this->serie($retorno->fecha_pago),
                'E' => $retorno->banco,
                'F' => (float) $retorno->subtotal,
                'G' => $this->texto($retorno->presentacion),
            ] : ['G' => 'NO HUBO INGRESO'],
        ]);

        return [
            'xml' => $this->hoja('hoja.xml', $m, $fecha, $filas),
            'dibujo' => strtr($this->plantilla('dibujo.xml'), [
                '{{CODIGO}}' => $this->esc($m['codigo']),
                // El recuadro es angosto: los códigos de cinco cifras van en letra menor
                '{{LETRA}}' => strlen($m['codigo']) > 3 ? '2200' : '3600',
            ]),
        ];
    }

    /**
     * Solo las filas con registro; sin registros, una sola con el aviso.
     *
     * @param  Collection<int, Ingreso>  $registros
     * @param  callable(?Ingreso, int): array{array, array}  $fila  estilos y valores por columna
     */
    private function filas(Collection $registros, int $encabezado, float $alto, callable $fila): string
    {
        $xml = '';

        foreach ($registros->isEmpty() ? [null] : $registros->values() as $i => $registro) {
            $r = $encabezado + $i + 1;
            $xml .= "<row r=\"{$r}\" ht=\"{$alto}\" customHeight=\"1\">".$this->celdas($r, ...$fila($registro, $i)).'</row>';
        }

        return $xml;
    }

    private function cabeEnUna(Collection $registros): bool
    {
        return $registros->count() <= ($this->carpeta === 'retornos' ? 30 : 40);
    }

    /** Alto de fila en puntos: baja del normal al mínimo si con eso los registros caben en una página. */
    private function alto(Collection $registros, float $normal, float $minimo, float $libre): float
    {
        return $this->cabeEnUna($registros)
            ? round(max($minimo, min($normal, $libre / max(1, $registros->count()))), 1)
            : $normal;
    }

    private function hoja(string $plantilla, array $m, CarbonInterface $fecha, string $filas): string
    {
        return strtr($this->plantilla($plantilla), [
            '{{FECHA}}' => $this->serie($fecha),
            '{{RECEPTOR}}' => $this->esc($m['receptor']->nombre),
            // Siempre a lo ancho de la hoja; 0 = las páginas que hagan falta
            '{{PAGINAS}}' => $this->cabeEnUna($m['ingresos']) ? 1 : 0,
            '{{FILAS}}' => $filas,
        ]);
    }

    private function celdas(int $fila, array $estilos, array $valores): string
    {
        $xml = '';

        foreach ($estilos as $columna => $estilo) {
            $valor = $valores[$columna] ?? null;
            $xml .= "<c r=\"{$columna}{$fila}\" s=\"{$estilo}\"".match (true) {
                $valor === null => '/>',
                is_string($valor) => ' t="inlineStr"><is><t>'.$this->esc($valor).'</t></is></c>',
                default => "><v>{$valor}</v></c>",
            };
        }

        return $xml;
    }

    /** Número si Excel puede guardarlo sin alterarlo; si no (ceros a la izquierda, letras), texto. */
    private function texto(string $valor): int|string
    {
        return preg_match('/^[1-9]\d{0,14}$/', $valor) ? (int) $valor : $valor;
    }

    private function serie(CarbonInterface $fecha): int
    {
        return (int) round(gmmktime(0, 0, 0, $fecha->month, $fecha->day, $fecha->year) / 86400) + 25569;
    }

    private function relacion(string $id, string $tipo, string $destino): string
    {
        return "<Relationship Id=\"{$id}\" Type=\"".self::NS_REL."/{$tipo}\" Target=\"{$destino}\"/>";
    }

    private function relaciones(string $contenido): string
    {
        return self::CABECERA.'<Relationships xmlns="'.self::NS_PKG."\">{$contenido}</Relationships>";
    }

    private function plantilla(string $archivo): string
    {
        return file_get_contents(resource_path("plantillas/{$this->carpeta}/{$archivo}"));
    }

    private function esc(string $texto): string
    {
        return htmlspecialchars($texto, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

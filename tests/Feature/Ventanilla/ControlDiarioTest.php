<?php

use App\Models\User;
use App\Models\Ventanilla\Ingreso;
use App\Models\Ventanilla\Receptor;
use App\Services\Ventanilla\CierreDiario;
use App\Services\Ventanilla\CierreExcel;
use Illuminate\Support\Carbon;

// Los tres receptores y los roles los crea la migración
function usuarioVentanilla(string $rol, ?string $alias = null): User
{
    $usuario = User::factory()->create();
    $usuario->assignRole($rol);

    if ($alias) {
        Receptor::where('alias', $alias)->update(['user_id' => $usuario->id]);
    }

    return $usuario;
}

function filaIngreso(array $cambios = []): array
{
    return $cambios + [
        'no_recibo' => '4880285', 'codigo' => '100', 'banco' => 'OCCIDENTE',
        'fecha_pago' => '2026-11-13', 'subtotal' => '200.50', 'presentacion' => '3637424',
    ];
}

function ingresoDe(string $alias, array $cambios = []): Ingreso
{
    return Receptor::firstWhere('alias', $alias)->ingresos()
        ->create(filaIngreso($cambios) + ['fecha_corte' => '2026-11-23']);
}

function hojasDeExcel(string $contenido): array
{
    $ruta = tempnam(sys_get_temp_dir(), 'prueba');
    file_put_contents($ruta, $contenido);
    $zip = new ZipArchive;
    $zip->open($ruta);
    $archivos = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $archivos[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
    }
    $zip->close();
    unlink($ruta);

    return $archivos;
}

it('exige sesión y rol', function () {
    $this->get(route('ventanilla.ingresos.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('ventanilla.ingresos.index'))->assertForbidden();
    $this->actingAs(usuarioVentanilla('receptor', 'KEVIN'))->get(route('ventanilla.receptores.index'))->assertForbidden();
});

it('muestra al receptor solo lo suyo aunque pida lo de otro', function () {
    ingresoDe('KEVIN', ['no_recibo' => '1111111']);
    ingresoDe('ELDER', ['no_recibo' => '2222222']);
    $kevin = usuarioVentanilla('receptor', 'KEVIN');
    $q = ['fecha' => '2026-11-23', 'receptor' => Receptor::firstWhere('alias', 'ELDER')->id];

    foreach (['index', 'imprimir'] as $ruta) {
        $this->actingAs($kevin)->get(route("ventanilla.ingresos.{$ruta}", $q))
            ->assertOk()->assertSee('1111111')->assertDontSee('2222222')->assertDontSee('ELDER');
    }

    $excel = implode('', hojasDeExcel($this->actingAs($kevin)->get(route('ventanilla.ingresos.excel', $q))->assertOk()->streamedContent()));
    expect($excel)->toContain('1111111')->not->toContain('2222222')->not->toContain('ELDER');
});

it('muestra el consolidado a control y producción, sin dejarle capturar', function () {
    ingresoDe('KEVIN', ['no_recibo' => '1111111']);
    ingresoDe('ELDER', ['no_recibo' => '2222222']);
    $encargado = usuarioVentanilla('control_produccion');

    $this->actingAs($encargado)->get(route('ventanilla.ingresos.index', ['fecha' => '2026-11-23']))
        ->assertOk()->assertSee('1111111')->assertSee('2222222');
    $this->actingAs($encargado)->putJson(route('ventanilla.ingresos.guardar'), [])->assertForbidden();
});

it('avisa a un receptor sin vincular o inactivo', function () {
    $this->actingAs(usuarioVentanilla('receptor'))->get(route('ventanilla.ingresos.index'))->assertOk()->assertSee('no está vinculado');

    $kevin = usuarioVentanilla('receptor', 'KEVIN');
    Receptor::where('alias', 'KEVIN')->update(['activo' => false]);
    $this->actingAs($kevin)->get(route('ventanilla.ingresos.index'))->assertSee('no está vinculado');
    $this->actingAs($kevin)->get(route('ventanilla.ingresos.excel'))->assertForbidden();
});

it('guarda, corrige y elimina en un solo paso', function () {
    $kevin = usuarioVentanilla('receptor', 'KEVIN');
    $a = ingresoDe('KEVIN');
    $b = ingresoDe('KEVIN', ['no_recibo' => '3']);

    $this->actingAs($kevin)->putJson(route('ventanilla.ingresos.guardar'), [
        'fecha_corte' => '2026-11-23',
        'eliminados' => [$b->id],
        'filas' => [['id' => $a->id] + filaIngreso(['subtotal' => '999']), ['id' => null] + filaIngreso(['no_recibo' => '5', 'codigo' => '12118'])],
    ])->assertOk()->assertJsonCount(2, 'ids')->assertJsonPath('repetidos', []);

    expect($a->fresh()->subtotal)->toBe('999.00')
        ->and(Ingreso::find($b->id))->toBeNull()
        ->and(Ingreso::firstWhere('codigo', '12118')->receptor->alias)->toBe('KEVIN');
});

it('no deja tocar registros de otro receptor', function () {
    $ajeno = ingresoDe('ELDER');
    $kevin = usuarioVentanilla('receptor', 'KEVIN');
    $ruta = route('ventanilla.ingresos.guardar');

    $this->actingAs($kevin)->putJson($ruta, ['fecha_corte' => '2026-11-23', 'filas' => [['id' => $ajeno->id] + filaIngreso(['subtotal' => '1'])]])
        ->assertUnprocessable();
    $this->actingAs($kevin)->putJson($ruta, ['fecha_corte' => '2026-11-23', 'filas' => [], 'eliminados' => [$ajeno->id]])->assertOk();

    expect($ajeno->fresh()->subtotal)->toBe('200.50');
});

it('rechaza filas mal llenadas y avisa de recibos repetidos', function () {
    $kevin = usuarioVentanilla('receptor', 'KEVIN');
    $ruta = route('ventanilla.ingresos.guardar');

    $this->actingAs($kevin)->putJson($ruta, ['fecha_corte' => '2026-11-23', 'filas' => [
        filaIngreso(['codigo' => '999', 'fecha_pago' => '2026-11-24', 'subtotal' => '0', 'no_recibo' => 'A1']),
    ]])->assertJsonValidationErrors(['filas.0.codigo', 'filas.0.fecha_pago', 'filas.0.subtotal', 'filas.0.no_recibo']);
    expect(Ingreso::count())->toBe(0);

    ingresoDe('ELDER');
    $this->actingAs($kevin)->putJson($ruta, ['fecha_corte' => '2026-11-23', 'filas' => [filaIngreso()]])
        ->assertOk()->assertJsonPath('repetidos', ['4880285']);
});

it('clasifica cada código en su hoja de Excel', function () {
    ingresoDe('KEVIN', ['no_recibo' => '1111111']);
    ingresoDe('KEVIN', ['no_recibo' => '7777777', 'codigo' => '12121', 'presentacion' => '0045']);

    $archivos = hojasDeExcel((new CierreExcel)->generar(new CierreDiario(Carbon::parse('2026-11-23'))));
    foreach ($archivos as $nombre => $xml) {
        if (! str_ends_with($nombre, '.png')) {
            expect(@simplexml_load_string($xml))->not->toBeFalse()->and($xml)->not->toContain('{{');
        }
    }

    preg_match_all('/<sheet name="([^"]+)"/', $archivos['xl/workbook.xml'], $m);
    expect($m[1])->toHaveCount(16)->and($m[1][11])->toBe('Kevin -100')->and($m[1][15])->toBe('Kevin -12121')
        ->and($archivos['xl/worksheets/sheet12.xml'])->toContain('1111111')->not->toContain('7777777')
        ->and($archivos['xl/worksheets/sheet16.xml'])->toContain('7777777')->toContain('<t>0045</t>')
        ->and($archivos['xl/worksheets/sheet13.xml'])->toContain('NO HUBO INGRESOS')
        ->and($archivos['xl/drawings/drawing16.xml'])->toContain('<a:t>12121</a:t>')
        ->and($archivos['xl/worksheets/sheet1.xml'])->toContain('<v>46349</v>');
});

it('imprime solo el código pedido y descarga el PDF', function () {
    ingresoDe('KEVIN', ['no_recibo' => '1111111']);
    ingresoDe('KEVIN', ['no_recibo' => '7777777', 'codigo' => '101']);
    $kevin = usuarioVentanilla('receptor', 'KEVIN');

    $this->actingAs($kevin)->get(route('ventanilla.ingresos.imprimir', ['fecha' => '2026-11-23', 'codigo' => '101']))
        ->assertOk()->assertSee('7777777')->assertDontSee('1111111')->assertSee('window.print()', false);
    $pdf = $this->actingAs($kevin)->get(route('ventanilla.ingresos.pdf', ['fecha' => '2026-11-23']))->assertOk();
    expect($pdf->getContent())->toStartWith('%PDF');
});

it('imprime solo la numeración de los registros que hay', function (string $tipo, string $vacio) {
    $receptor = Receptor::firstWhere('alias', 'KEVIN');
    $crear = fn (int $n) => $receptor->{$tipo}()->create(filaIngreso(['no_recibo' => "90000{$n}"]) + ['fecha_corte' => '2026-11-23']);
    $crear(1);
    $crear(2);
    $q = ['fecha' => '2026-11-23', 'receptor' => $receptor->id];
    $jefe = usuarioVentanilla('control_produccion');
    $html = fn (string $codigo) => $this->actingAs($jefe)->get(route("ventanilla.{$tipo}.imprimir", $q + ['codigo' => $codigo]))->assertOk()->getContent();

    expect($html('100'))->toContain('>1</div>', '>2</div>', '900002')->not->toContain('>3</div>')
        ->and($html('101'))->toContain($vacio)->not->toContain('>1</div>');

    $archivos = hojasDeExcel((new CierreExcel)->generar(new CierreDiario(Carbon::parse('2026-11-23'), $receptor, $tipo)));
    $hoja = $archivos['xl/worksheets/sheet'.($tipo === 'retornos' ? 1 : 2).'.xml'];
    $inicio = $tipo === 'retornos' ? 17 : 19;
    expect($hoja)->toContain('<row r="'.($inicio + 1).'"')->not->toContain('<row r="'.($inicio + 2).'"');
})->with([['ingresos', 'NO HUBO INGRESOS'], ['retornos', 'NO HUBO INGRESO']]);

it('lleva los retornos aparte de los ingresos y sin el código 12121', function () {
    ingresoDe('KEVIN', ['no_recibo' => '1111111']);
    $kevin = usuarioVentanilla('receptor', 'KEVIN');
    $ruta = route('ventanilla.retornos.guardar');

    $this->actingAs($kevin)->putJson($ruta, ['fecha_corte' => '2026-11-23', 'filas' => [filaIngreso(['codigo' => '12121'])]])
        ->assertJsonValidationErrors('filas.0.codigo');
    $this->actingAs($kevin)->putJson($ruta, ['fecha_corte' => '2026-11-23', 'filas' => [filaIngreso(['no_recibo' => '2222222', 'codigo' => '12118'])]])->assertOk();
    Receptor::firstWhere('alias', 'ELDER')->retornos()->create(filaIngreso(['no_recibo' => '3333333']) + ['fecha_corte' => '2026-11-23']);
    expect(Ingreso::count())->toBe(1);

    $q = ['fecha' => '2026-11-23'];
    $this->get(route('ventanilla.retornos.index', $q))->assertOk()->assertSee('2222222')->assertDontSee('1111111')->assertDontSee('3333333')->assertDontSee('12121');
    $this->get(route('ventanilla.ingresos.index', $q))->assertSee('1111111')->assertDontSee('2222222');
    expect($this->get(route('ventanilla.retornos.pdf', $q))->assertOk()->getContent())->toStartWith('%PDF');

    $archivos = hojasDeExcel($this->get(route('ventanilla.retornos.excel', $q))->assertOk()->streamedContent());
    preg_match_all('/<sheet name="([^"]+)"/', $archivos['xl/workbook.xml'], $m);
    expect($m[1])->toBe(['RETORNOS_100', 'RETORNOS_101', 'RETORNOS_108', 'RETORNOS_12118'])
        ->and($archivos['xl/worksheets/sheet4.xml'])->toContain('2222222')->not->toContain('{{')
        ->and($archivos['xl/drawings/drawing4.xml'])->toContain('<a:t>12118</a:t>')->not->toContain('{{');

    $this->actingAs(usuarioVentanilla('control_produccion'))->get(route('ventanilla.retornos.index', $q))
        ->assertOk()->assertSee('2222222')->assertSee('3333333')->assertDontSee('1111111');
});

it('administra receptores', function () {
    $encargado = usuarioVentanilla('control_produccion');
    $nuevo = usuarioVentanilla('receptor');
    $datos = ['nombre' => 'luis enrique umansor', 'alias' => 'luis', 'user_id' => $nuevo->id, 'activo' => '1'];

    $this->actingAs($encargado)->get(route('ventanilla.receptores.create'))->assertOk()->assertSee($nuevo->email);
    $this->actingAs($encargado)->post(route('ventanilla.receptores.store'), $datos)->assertRedirect();
    $luis = Receptor::firstWhere('alias', 'LUIS');
    expect($luis->nombre)->toBe('LUIS ENRIQUE UMANSOR')->and($luis->activo)->toBeTrue();

    // Ni nombre corto repetido ni un usuario en dos receptores
    $this->post(route('ventanilla.receptores.store'), ['alias' => 'Kevin'] + $datos)->assertSessionHasErrors(['alias', 'user_id']);

    $this->put(route('ventanilla.receptores.update', $luis), ['nombre' => 'Luis U', 'alias' => 'LUIS'])->assertRedirect();
    expect($luis->fresh()->activo)->toBeFalse()->and($luis->fresh()->user_id)->toBeNull();
    $this->get(route('ventanilla.receptores.edit', $luis))->assertOk();
    $this->get(route('ventanilla.receptores.index'))->assertOk()->assertSee('LUIS U');
});

it('ocupa el ancho de la hoja al imprimir y no pierde registros entre páginas', function (string $tipo, int $registros, int $paginas) {
    $receptor = Receptor::firstWhere('alias', 'KEVIN');
    foreach (range(1, $registros) as $n) {
        $receptor->{$tipo}()->create(filaIngreso(['no_recibo' => (string) (900000 + $n)]) + ['fecha_corte' => '2026-11-23']);
    }

    $html = $this->actingAs(usuarioVentanilla('control_produccion'))
        ->get(route("ventanilla.{$tipo}.imprimir", ['fecha' => '2026-11-23', 'receptor' => $receptor->id, 'codigo' => '100']))
        ->assertOk()->getContent();

    expect(substr_count($html, '<div class="hoja'))->toBe($paginas);
    foreach (range(1, $registros) as $n) {
        expect(substr_count($html, '>'.(900000 + $n).'</div>'))->toBe(1);
    }

    // Caja del nombre del receptor: termina en el margen derecho (612 - 24) y ninguna fila pasa del inferior
    preg_match_all('/class="c[^"]*" style="left:([\d.]+)pt;top:([\d.]+)pt;width:([\d.]+)pt;height:([\d.]+)pt/', $html, $cajas, PREG_SET_ORDER);
    expect(max(array_map(fn ($c) => $c[1] + $c[3], $cajas)))->toEqualWithDelta(588, 1)
        ->and(min(array_column($cajas, 1)))->toEqualWithDelta(24, 1)
        ->and(max(array_map(fn ($c) => $c[2] + $c[4], $cajas)))->toBeLessThanOrEqual(762.5);
})->with([['ingresos', 37, 1], ['ingresos', 45, 1], ['ingresos', 46, 2], ['ingresos', 100, 3], ['retornos', 8, 1], ['retornos', 60, 2]]);

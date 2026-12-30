<?php

    use App\Http\Controllers\ProfileController;
    use Illuminate\Support\Facades\Route;
    use App\Http\Controllers\PlanTrabajoController;
    use App\Http\Controllers\Admin\UserController;
    use App\Http\Controllers\PlanActividadController;
    use App\Http\Controllers\CalendarioEditorialController;
    use App\Http\Controllers\CalendarioEditorialDashboardController;
    use App\Http\Controllers\GorAntecedenteRegistralController;
    use App\Http\Controllers\ControlAudienciaController;
    use App\Http\Controllers\GorResumenController;
    use App\Http\Controllers\Cobranza\EmpresaController;
    use App\Http\Controllers\Cobranza\PagoController;
    use App\Http\Controllers\Cobranza\CargoController;
    use App\Http\Controllers\Cobranza\DashboardController;
    use App\Http\Controllers\Cobranza\RutaController;
    use App\Http\Controllers\RrhhEmpleadoController;
    use App\Http\Controllers\RrhhVacacionesPeriodoController;
    use App\Http\Controllers\RrhhVacacionesController;
    use App\Http\Controllers\RrhhVacacionesColectivasController;
    use App\Http\Controllers\ValidacionQrController;
    use App\Http\Controllers\DashboardTIController;

    Route::get('/', function () {
        return view('welcome');
    });



    Route::middleware(['auth', 'role:admin_ti'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::resource('users', UserController::class);
            Route::get('permisos', [\App\Http\Controllers\Admin\PermisoController::class, 'index'])->name('permisos.index');
            Route::put('permisos', [\App\Http\Controllers\Admin\PermisoController::class, 'update'])->name('permisos.update');
        });

    Route::get('/dashboard-ti', [DashboardTIController::class, 'index'])
        ->middleware(['auth', 'permission:ver dashboard_ti'])
        ->name('dashboard-ti.index');

    Route::middleware(['auth', 'permission:ver validaciones_qr'])->group(function () {
        Route::resource('validaciones_qr', ValidacionQrController::class);
    });
    Route::get('/validar/{token}', [ValidacionQrController::class, 'validar'])->name('validaciones_qr.validar');
    Route::get('/qr/{token}', [ValidacionQrController::class, 'descargarQr'])->name('validaciones_qr.qr');
    Route::get('/qr-preview/{token}', [ValidacionQrController::class, 'qrPreview']);


    Route::middleware(['auth', 'permission:ver gor_resumen'])->group(function () {
        Route::get('/gor/resumen', [GorResumenController::class, 'index'])->name('gor.resumen');
    });

    // Plan de Trabajo: TI arma el plan y registra avances; gerencia consulta y revisa
    Route::middleware(['auth', 'role:admin_ti'])->group(function () {

        Route::get(
            'plan-trabajo/{plan}/actividad/create',
            [PlanActividadController::class, 'create']
        )
            ->name('plan-actividad.create');

        Route::post(
            'plan-trabajo/{plan}/actividad',
            [PlanActividadController::class, 'store']
        )
            ->name('plan-actividad.store');

        Route::post(
            'plan-actividad/{plan_actividad}/ejecucion',
            [\App\Http\Controllers\ActividadEjecucionController::class, 'store']
        )->name('actividad.ejecucion.store');
    });

    Route::middleware(['auth', 'permission:ver plan_trabajo'])->group(function () {
        Route::get(
            'actividad-ejecucion/{ejecucion}/evidencia',
            [\App\Http\Controllers\ActividadEjecucionController::class, 'evidencia']
        )->name('actividad.ejecucion.evidencia');
    });



    Route::middleware(['auth', 'permission:ver control'])->group(function () {

        Route::prefix('control')->group(function () {
            Route::get('/', [\App\Http\Controllers\ControlRecordatorioController::class, 'index'])->name('control.index');
            Route::get('/crear', [\App\Http\Controllers\ControlRecordatorioController::class, 'create'])->name('control.create');
            Route::post('/', [\App\Http\Controllers\ControlRecordatorioController::class, 'store'])->name('control.store');
            Route::get('/{id}/editar', [\App\Http\Controllers\ControlRecordatorioController::class, 'edit'])->name('control.edit');
            Route::put('/{id}', [\App\Http\Controllers\ControlRecordatorioController::class, 'update'])->name('control.update');
            Route::delete('/{id}', [\App\Http\Controllers\ControlRecordatorioController::class, 'destroy'])->name('control.destroy');
        });
    });

    Route::middleware(['auth', 'permission:ver calendario_resumen'])
        ->prefix('calendario-editorial')
        ->name('calendario-editorial.')
        ->group(function () {

            Route::get('/dashboard', [CalendarioEditorialDashboardController::class, 'index'])
                ->name('dashboard');
        });




    Route::middleware(['auth', 'permission:ver gor_antecedentes'])
        ->prefix('gor')
        ->name('gor.')
        ->group(function () {

            Route::get('/antecedentes', [GorAntecedenteRegistralController::class, 'index'])
                ->name('antecedentes.index');

            Route::get('/antecedentes/create', [GorAntecedenteRegistralController::class, 'create'])
                ->name('antecedentes.create');

            Route::post('/antecedentes', [GorAntecedenteRegistralController::class, 'store'])
                ->name('antecedentes.store');

            Route::get('/antecedentes/{id}/edit', [GorAntecedenteRegistralController::class, 'edit'])
                ->name('antecedentes.edit');

            Route::put('/antecedentes/{id}', [GorAntecedenteRegistralController::class, 'update'])
                ->name('antecedentes.update');

            Route::get(
                '/antecedentes/{id}',
                [GorAntecedenteRegistralController::class, 'show']
            )->name('antecedentes.show');

            Route::get('/antecedentes/{id}/comprobante', [GorAntecedenteRegistralController::class, 'comprobante'])
                ->name('antecedentes.comprobante');
        });



    Route::middleware(['auth', 'permission:ver calendario'])
        ->prefix('calendario-editorial')
        ->name('calendario-editorial.')
        ->group(function () {

            Route::get('/', [CalendarioEditorialController::class, 'index'])
                ->name('index');

            // Crear: los mismos roles que ven el botón "Nueva Publicación"
            Route::get('/crear', [CalendarioEditorialController::class, 'create'])
                ->middleware('role:admin_ti|calendario')
                ->name('create');

            Route::post('/', [CalendarioEditorialController::class, 'store'])
                ->middleware('role:admin_ti|calendario')
                ->name('store');

            // Van antes de las rutas con {calendarioEditorial}; si no, 'calendar' se toma como id
            Route::get('/calendar', [CalendarioEditorialController::class, 'calendar'])
                ->name('calendar');

            Route::get('/calendar/eventos', [CalendarioEditorialController::class, 'eventos'])
                ->name('calendar.eventos');

            Route::get('/{calendarioEditorial}/editar', [CalendarioEditorialController::class, 'edit'])
                ->name('edit');

            Route::put('/{calendarioEditorial}', [CalendarioEditorialController::class, 'update'])
                ->name('update');

            Route::post('/{calendarioEditorial}/publicar', [CalendarioEditorialController::class, 'marcarPublicado'])
                ->middleware('role:admin_ti')
                ->name('publicar');

            Route::get('/{calendarioEditorial}', [CalendarioEditorialController::class, 'show'])
                ->name('show');

            // Registros viejos que solo guardaron el archivo en la columna adjunto_path
            Route::get('/{calendarioEditorial}/adjunto', [CalendarioEditorialController::class, 'verAdjuntoPrincipal'])
                ->name('adjunto-principal');
        });

    Route::get(
        '/calendario-editorial/adjuntos/{adjunto}',
        [CalendarioEditorialController::class, 'verAdjunto']
    )->middleware(['auth', 'permission:ver calendario'])->name('calendario-editorial.adjuntos.show');

    Route::delete(
        '/calendario-editorial/adjuntos/{adjunto}',
        [CalendarioEditorialController::class, 'destroyAdjunto']
    )->middleware(['auth', 'permission:ver calendario'])->name('calendario-editorial.adjuntos.destroy');


    // Bitácora de Actividades TI: registra y edita TI; gerencia consulta
    Route::middleware(['auth', 'role:admin_ti'])->group(function () {
        Route::get('/bitacora/create', [App\Http\Controllers\BitacoraActividadController::class, 'create'])
            ->name('bitacora.create');
        Route::post('/bitacora', [App\Http\Controllers\BitacoraActividadController::class, 'store'])
            ->name('bitacora.store');
        Route::get('/bitacora/{id}/editar', [App\Http\Controllers\BitacoraActividadController::class, 'edit'])
            ->name('bitacora.edit');
        Route::put('/bitacora/{id}', [App\Http\Controllers\BitacoraActividadController::class, 'update'])
            ->name('bitacora.update');
    });

    Route::middleware(['auth', 'permission:ver bitacora'])->group(function () {

        Route::get('/bitacora', [App\Http\Controllers\BitacoraActividadController::class, 'index'])
            ->name('bitacora.index');
        Route::get('/bitacora/{id}', [App\Http\Controllers\BitacoraActividadController::class, 'show'])
            ->name('bitacora.show');
        Route::get('/bitacora/{id}/evidencia', [App\Http\Controllers\BitacoraActividadController::class, 'evidencia'])
            ->name('bitacora.evidencia');
    });
    Route::middleware(['auth', 'permission:ver dashboard_ti'])->group(function () {
        Route::get('/gerente/dashboard-ti', [App\Http\Controllers\DashboardTIController::class, 'index'])
            ->name('dashboard.ti');
    });

    // Crear y editar el plan: solo TI (antes que el resource, para que 'create' no se tome como {plan})
    Route::middleware(['auth', 'role:admin_ti'])->group(function () {

        Route::resource('plan-trabajo', PlanTrabajoController::class)
            ->parameters(['plan-trabajo' => 'plan'])
            ->only(['create', 'store', 'edit', 'update']);

        Route::get(
            'plan-actividad/{actividad}/edit',
            [PlanActividadController::class, 'edit']
        )
            ->name('plan-actividad.edit');

        Route::put(
            'plan-actividad/{actividad}',
            [PlanActividadController::class, 'update']
        )
            ->name('plan-actividad.update');
    });

    Route::middleware(['auth', 'permission:ver plan_trabajo'])->group(function () {

        // Sin destroy: no hay borrado de planes
        Route::resource('plan-trabajo', PlanTrabajoController::class)
            ->parameters(['plan-trabajo' => 'plan'])
            ->only(['index', 'show']);

        // aprobar/rechazar están más abajo, solo para gerencia

        Route::get(
            'plan-actividad/{actividad}',
            [PlanActividadController::class, 'show']
        )
            ->name('plan-actividad.show');
    });
    // Enviar a revisión (Admin TI)
    Route::middleware(['auth', 'role:admin_ti'])->group(function () {
        Route::post('plan-trabajo/{plan}/enviar', [PlanTrabajoController::class, 'enviar'])
            ->name('plan-trabajo.enviar');
    });

    // Aprobar / Rechazar (Gerencia)
    Route::middleware(['auth', 'role:gerencia'])->group(function () {
        Route::post('plan-trabajo/{plan}/aprobar', [PlanTrabajoController::class, 'aprobar'])
            ->name('plan-trabajo.aprobar');

        Route::post('plan-trabajo/{plan}/rechazar', [PlanTrabajoController::class, 'rechazar'])
            ->name('plan-trabajo.rechazar');
    });

    Route::middleware(['auth', 'permission:ver audiencias'])
        ->prefix('audiencias')
        ->name('audiencias.')
        ->group(function () {

            Route::get('/', [ControlAudienciaController::class, 'index'])
                ->name('index');

            Route::get('/create', [ControlAudienciaController::class, 'create'])
                ->name('create');

            Route::post('/', [ControlAudienciaController::class, 'store'])
                ->name('store');

            Route::get('/{id}', [ControlAudienciaController::class, 'show'])
                ->name('show');

            Route::get('/{id}/edit', [ControlAudienciaController::class, 'edit'])
                ->name('edit');

            Route::put('/{id}', [ControlAudienciaController::class, 'update'])
                ->name('update');
        });



    Route::get('/dashboard', function () {
        return view('dashboard');
    })->middleware(['auth', 'verified'])->name('dashboard');


    Route::middleware(['auth', 'permission:ver cobranza'])
        ->prefix('cobranza-socios')
        ->name('cobranza.')
        ->group(function () {

            Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

            Route::resource('/empresas', EmpresaController::class);

            // Cargos (estado de cuenta)
            Route::get('/cargos', [CargoController::class, 'index'])->name('cargos.index');
            Route::post('/cargos/generar', [CargoController::class, 'generar'])->name('cargos.generar');
            Route::post('/cargos/{cargo}/anular', [CargoController::class, 'anular'])->name('cargos.anular');

            // Pagos
            Route::get('/pagos', [PagoController::class, 'index'])->name('pagos.index');
            Route::get('/pagos/crear/{empresa}', [PagoController::class, 'create'])->name('pagos.create');
            Route::post('/pagos', [PagoController::class, 'store'])->name('pagos.store');

            // Rutas de cobro (base)
            Route::resource('/rutas', RutaController::class)->only(['index', 'create', 'store', 'show']);
            Route::post('/rutas/{ruta}/ordenar', [RutaController::class, 'ordenarPorCercania'])->name('rutas.ordenar');
            Route::post('/rutas/{ruta}/check/{empresa}', [RutaController::class, 'check'])->name('rutas.check');

            // Categorías
            Route::resource('categorias', \App\Http\Controllers\Cobranza\CategoriaController::class)
                ->only(['index', 'store', 'update']);

            // Tipos de Empresa
            Route::resource('tipos-empresa', \App\Http\Controllers\Cobranza\TipoEmpresaController::class)
                ->only(['index', 'store', 'update']);

            // Rangos de Capital
            Route::resource('capital-rangos', \App\Http\Controllers\Cobranza\CapitalRangoController::class)
                ->only(['index', 'store', 'update']);

            // Rutas sugeridas por el sistema
            Route::post('/rutas/sugerir', [RutaController::class, 'sugerir'])
                ->name('rutas.sugerir');

            Route::post('/rutas/{ruta}/confirmar', [RutaController::class, 'confirmar'])
                ->name('rutas.confirmar');

            // Rutas del gestor
            Route::get('/mis-rutas', [RutaController::class, 'misRutas'])
                ->name('rutas.mis');

            Route::get('/rutas/{ruta}/mi-ruta', [RutaController::class, 'miRuta'])
                ->name('rutas.mi_ruta');

            Route::get(
                '/rutas/{ruta}/pdf',
                [RutaController::class, 'pdf']
            )->name('rutas.pdf');

            Route::post('/rutas/{ruta}/reasignar-empresa', [RutaController::class, 'reasignarEmpresa'])
                ->name('rutas.reasignar_empresa');

            Route::post('/rutas/{ruta}/asignar-gestores', [RutaController::class, 'asignarGestores'])
                ->middleware('role:admin_ti|gerencia')
                ->name('rutas.asignar');

            // Estado de cuenta por empresa
            Route::get('/empresas/{empresa}/estado-cuenta', [EmpresaController::class, 'estadoCuenta'])
                ->name('empresas.estado_cuenta');
            Route::get('/empresas/{empresa}/estado-cuenta/pdf', [EmpresaController::class, 'estadoCuentaPdf'])
                ->name('empresas.estado_cuenta_pdf');

            Route::post(
                '/rutas/{ruta}/agregar-empresa',
                [RutaController::class, 'agregarEmpresa']
            )->name('rutas.agregar_empresa');
        });

    Route::middleware(['auth', 'permission:ver reporte_pagos'])
        ->prefix('cobranza-socios/reportes')
        ->name('cobranza.reportes.')
        ->group(function () {
            Route::get('pagos', [\App\Http\Controllers\Cobranza\ReportePagosController::class, 'index'])
                ->name('pagos');
        });

    Route::middleware('auth')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
        Route::post('/profile/foto', [ProfileController::class, 'guardarFoto'])->name('profile.foto.guardar');
        Route::delete('/profile/foto', [ProfileController::class, 'quitarFoto'])->name('profile.foto.quitar');
        Route::get('/profile/foto/{user}', [ProfileController::class, 'foto'])->name('profile.foto');
    });




    // Recursos Humanos
    Route::middleware(['auth', 'permission:ver empleados'])
        ->prefix('rrhh')
        ->group(function () {

            Route::resource('empleados', RrhhEmpleadoController::class)->except(['show', 'destroy']);

            Route::patch('empleados/{empleado}/estado', [RrhhEmpleadoController::class, 'cambiarEstado'])
                ->name('empleados.estado');
        });

    Route::middleware(['auth', 'permission:ver vacaciones'])
        ->prefix('rrhh')
        ->group(function () {

            Route::get('vacaciones', [RrhhVacacionesController::class, 'index'])->name('vacaciones.index');

            // Acreditación por aniversario (también corre a diario: rrhh:acreditar-vacaciones)
            Route::post('vacaciones/procesar-acreditaciones', [RrhhVacacionesPeriodoController::class, 'procesar'])
                ->name('vacaciones.procesar');

            // Días colectivos (Semana Santa, Semana Morazánica, 24 y 31 de diciembre)
            Route::get('vacaciones/colectivos/crear', [RrhhVacacionesColectivasController::class, 'crear'])
                ->name('vacaciones.colectivos.crear');

            Route::post('vacaciones/colectivos', [RrhhVacacionesColectivasController::class, 'guardar'])
                ->name('vacaciones.colectivos.guardar');

            Route::get('vacaciones/solicitud/{empleado}', [RrhhVacacionesController::class, 'crearSolicitud'])
                ->name('vacaciones.crear');

            Route::post('vacaciones/guardar', [RrhhVacacionesController::class, 'guardarSolicitud'])
                ->name('vacaciones.guardar');

            Route::get('vacaciones/{empleado}/historial', [RrhhVacacionesController::class, 'historial'])
                ->name('vacaciones.historial');

            Route::get('vacaciones/movimiento/{movimiento}/editar', [RrhhVacacionesController::class, 'editarMovimiento'])
                ->name('vacaciones.editar');

            Route::put('vacaciones/movimiento/{movimiento}', [RrhhVacacionesController::class, 'actualizarMovimiento'])
                ->name('vacaciones.actualizar');

            Route::patch('vacaciones/movimiento/{movimiento}/anular', [RrhhVacacionesController::class, 'anularMovimiento'])
                ->name('vacaciones.anular');

            Route::get('vacaciones/movimiento/{movimiento}/comprobante', [RrhhVacacionesController::class, 'comprobante'])
                ->name('vacaciones.comprobante');
        });

    // Ventanilla: el receptor captura y ve solo lo suyo; los demás roles con permiso ven el consolidado
    foreach ([
        'ingresos' => \App\Http\Controllers\Ventanilla\IngresoController::class,
        'retornos' => \App\Http\Controllers\Ventanilla\RetornoController::class,
    ] as $tipo => $controlador) {
        Route::middleware(['auth', "permission:ver ventanilla_{$tipo}"])
            ->prefix("ventanilla/{$tipo}")
            ->name("ventanilla.{$tipo}.")
            ->controller($controlador)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::put('/', 'guardar')->middleware('role:receptor')->name('guardar');
                Route::get('/imprimir', 'imprimir')->name('imprimir');
                Route::get('/pdf', 'pdf')->name('pdf');
                Route::get('/excel', 'excel')->name('excel');
            });
    }

    Route::middleware(['auth', 'permission:ver ventanilla_receptores'])
        ->prefix('ventanilla')
        ->name('ventanilla.')
        ->group(function () {
            Route::resource('receptores', \App\Http\Controllers\Ventanilla\ReceptorController::class)
                ->parameters(['receptores' => 'receptor'])
                ->except(['show', 'destroy']);
        });

    require __DIR__ . '/auth.php';

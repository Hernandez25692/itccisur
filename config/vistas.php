<?php

/*
| Vistas del sistema: de aquí salen el menú y la pantalla "Permisos por vista".
|
| "roles" es solo el reparto inicial, cuando la vista se registra (App\Services\Vistas::sincronizar).
| Después manda lo que admin_ti marque en pantalla. admin_ti siempre las ve todas.
|
| Para agregar una vista: ponerla aquí, proteger sus rutas con 'permission:ver <clave>' y
| llamar a Vistas::sincronizar() desde una migración.
*/

return [

    'vistas' => [
        'validaciones_qr' => ['seccion' => 'Principal', 'titulo' => 'QR Validaciones', 'nota' => 'Crear, editar y eliminar certificados con QR', 'roles' => []],
        'calendario_resumen' => ['seccion' => 'Principal', 'titulo' => 'Resumen Calendario', 'nota' => 'Solo consulta', 'roles' => ['gerencia', 'usuario', 'calendario']],
        'gor_resumen' => ['seccion' => 'Principal', 'titulo' => 'Resumen GOR', 'nota' => 'Solo consulta', 'roles' => ['GOR', 'gerencia', 'GOR_Gerencia']],
        'dashboard_ti' => ['seccion' => 'Principal', 'titulo' => 'Dashboard TI', 'nota' => 'Solo consulta', 'roles' => ['gerencia']],
        'reporte_pagos' => ['seccion' => 'Principal', 'titulo' => 'Reporte de Pagos', 'nota' => 'Solo consulta', 'roles' => ['gerencia']],
        'calendario' => ['seccion' => 'Gestión', 'titulo' => 'Calendario', 'nota' => 'Consulta; crear es de admin_ti y calendario', 'roles' => ['gerencia', 'usuario', 'calendario']],
        'gor_antecedentes' => ['seccion' => 'GOR', 'titulo' => 'Antecedentes Registrales', 'nota' => 'Consultar, crear y editar', 'roles' => ['GOR', 'gerencia', 'GOR_Gerencia']],
        'audiencias' => ['seccion' => 'GOR', 'titulo' => 'Control de Audiencias', 'nota' => 'Consultar, crear y editar', 'roles' => ['GOR', 'gerencia', 'GOR_Gerencia']],
        'empleados' => ['seccion' => 'RRHH', 'titulo' => 'Control de Empleados', 'nota' => 'Consultar, crear y editar', 'roles' => ['rrhh']],
        'vacaciones' => ['seccion' => 'RRHH', 'titulo' => 'Control de Vacaciones', 'nota' => 'Consultar, registrar y anular', 'roles' => ['rrhh']],
        'ventanilla_ingresos' => ['seccion' => 'Ventanilla', 'titulo' => 'Control Diario', 'nota' => 'El receptor captura y ve lo suyo; los demás, el consolidado', 'roles' => ['receptor', 'control_produccion', 'GOR_Gerencia']],
        'ventanilla_retornos' => ['seccion' => 'Ventanilla', 'titulo' => 'Retornos', 'nota' => 'El receptor captura y ve lo suyo; los demás, el consolidado', 'roles' => ['receptor', 'control_produccion', 'GOR_Gerencia']],
        'ventanilla_receptores' => ['seccion' => 'Ventanilla', 'titulo' => 'Receptores', 'nota' => 'Agregar, editar y vincular receptores con usuarios', 'roles' => ['control_produccion', 'GOR_Gerencia']],
        'cobranza' => ['seccion' => 'Cobranza', 'titulo' => 'Cobranza', 'nota' => 'Panel, empresas, cargos, pagos y rutas', 'roles' => ['cobranza']],
        'control' => ['seccion' => 'Control TI', 'titulo' => 'Renovaciones', 'nota' => 'Consultar, crear y editar', 'roles' => ['gerencia']],
        'bitacora' => ['seccion' => 'Control TI', 'titulo' => 'Bitácora TI', 'nota' => 'Consulta; registrar es de admin_ti', 'roles' => ['gerencia']],
        'plan_trabajo' => ['seccion' => 'Control TI', 'titulo' => 'Plan de Trabajo TI', 'nota' => 'Consulta; editar es de admin_ti', 'roles' => ['gerencia']],
    ],

    // sección => opciones. "vista" null = cualquiera con sesión; 'admin' = solo admin_ti.
    'menu' => [
        'Principal' => [
            ['titulo' => 'Inicio', 'icono' => 'fa-home', 'ruta' => 'dashboard', 'vista' => null],
            ['titulo' => 'QR Validaciones', 'icono' => 'fa-qrcode', 'ruta' => 'validaciones_qr.index', 'activo' => ['validaciones_qr.*'], 'vista' => 'validaciones_qr'],
            ['titulo' => 'Resumen Calendario', 'icono' => 'fa-chart-line', 'ruta' => 'calendario-editorial.dashboard', 'vista' => 'calendario_resumen'],
            ['titulo' => 'Resumen GOR', 'icono' => 'fa-chart-bar', 'ruta' => 'gor.resumen', 'vista' => 'gor_resumen'],
            ['titulo' => 'Dashboard TI', 'icono' => 'fa-chart-line', 'ruta' => 'dashboard.ti', 'activo' => ['dashboard.ti', 'dashboard-ti.index'], 'vista' => 'dashboard_ti'],
            ['titulo' => 'Reporte de Pagos', 'icono' => 'fa-file-invoice-dollar', 'ruta' => 'cobranza.reportes.pagos', 'vista' => 'reporte_pagos'],
        ],
        'Gestión' => [
            ['titulo' => 'Calendario', 'icono' => 'fa-calendar-alt', 'ruta' => 'calendario-editorial.index', 'activo' => ['calendario-editorial.*'], 'excepto' => 'calendario-editorial.dashboard', 'vista' => 'calendario'],
        ],
        'GOR' => [
            ['titulo' => 'Antecedentes Registrales', 'icono' => 'fa-file-alt', 'ruta' => 'gor.antecedentes.index', 'activo' => ['gor.antecedentes.*'], 'vista' => 'gor_antecedentes'],
            ['titulo' => 'Control de Audiencias', 'icono' => 'fa-gavel', 'ruta' => 'audiencias.index', 'activo' => ['audiencias.*'], 'vista' => 'audiencias'],
        ],
        'RRHH' => [
            ['titulo' => 'Control de Empleados', 'icono' => 'fa-user-tie', 'ruta' => 'empleados.index', 'activo' => ['empleados.*'], 'vista' => 'empleados'],
            ['titulo' => 'Control de Vacaciones', 'icono' => 'fa-umbrella-beach', 'ruta' => 'vacaciones.index', 'activo' => ['vacaciones.*'], 'vista' => 'vacaciones'],
        ],
        'Ventanilla' => [
            ['titulo' => 'Control Diario', 'icono' => 'fa-cash-register', 'ruta' => 'ventanilla.ingresos.index', 'activo' => ['ventanilla.ingresos.*'], 'vista' => 'ventanilla_ingresos'],
            ['titulo' => 'Retornos', 'icono' => 'fa-undo', 'ruta' => 'ventanilla.retornos.index', 'activo' => ['ventanilla.retornos.*'], 'vista' => 'ventanilla_retornos'],
            ['titulo' => 'Receptores', 'icono' => 'fa-id-badge', 'ruta' => 'ventanilla.receptores.index', 'activo' => ['ventanilla.receptores.*'], 'vista' => 'ventanilla_receptores'],
        ],
        'Cobranza' => [
            ['titulo' => 'Panel Cobranza', 'icono' => 'fa-chart-pie', 'ruta' => 'cobranza.dashboard', 'activo' => ['cobranza.dashboard', 'cobranza.empresas.*', 'cobranza.cargos.*', 'cobranza.pagos.*', 'cobranza.categorias.*', 'cobranza.tipos-empresa.*', 'cobranza.capital-rangos.*'], 'vista' => 'cobranza'],
            ['titulo' => 'Mis Rutas', 'icono' => 'fa-map-marked-alt', 'ruta' => 'cobranza.rutas.mis', 'activo' => ['cobranza.rutas.*'], 'vista' => 'cobranza'],
        ],
        'Control TI' => [
            ['titulo' => 'Renovaciones', 'icono' => 'fa-shield', 'ruta' => 'control.index', 'activo' => ['control.*'], 'vista' => 'control'],
            ['titulo' => 'Bitácora TI', 'icono' => 'fa-book', 'ruta' => 'bitacora.index', 'activo' => ['bitacora.*'], 'vista' => 'bitacora'],
            ['titulo' => 'Plan de Trabajo TI', 'icono' => 'fa-list-check', 'ruta' => 'plan-trabajo.index', 'activo' => ['plan-trabajo.*', 'plan-actividad.*'], 'vista' => 'plan_trabajo'],
        ],
        'Administración' => [
            ['titulo' => 'Gestión de Usuarios', 'icono' => 'fa-users', 'ruta' => 'admin.users.index', 'activo' => ['admin.users.*'], 'vista' => 'admin'],
            ['titulo' => 'Permisos por Vista', 'icono' => 'fa-user-lock', 'ruta' => 'admin.permisos.index', 'activo' => ['admin.permisos.*'], 'vista' => 'admin'],
        ],
    ],
];

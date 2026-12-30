<x-app-layout>
    @include('ventanilla.estilos')
    @php
        $fecha = $cierre->fecha->format('Y-m-d');
        $registros = $cierre->ingresos->map(fn ($r) => [
            'fecha_pago' => $r->fecha_pago->format('Y-m-d'),
        ] + $r->only(['id', 'no_recibo', 'codigo', 'banco', 'subtotal', 'presentacion']));
    @endphp

    <div class="vt">
        <div class="barra">
            <div>
                <h1>{{ $config['titulo'] }}</h1>
                <p class="sub">{{ $cierre->receptor->nombre }}</p>
            </div>
            <div class="acciones">
                <form method="GET">
                    <label for="fecha">{{ $config['fecha'] }}</label>
                    <input type="date" id="fecha" name="fecha" value="{{ $fecha }}" required onchange="this.form.submit()">
                </form>
                <button type="button" class="btn" data-url="{{ route("ventanilla.{$tipo}.excel", ['fecha' => $fecha]) }}" data-accion="bajar">
                    <i class="fas fa-file-excel"></i> Excel</button>
                <button type="button" class="btn" data-url="{{ route("ventanilla.{$tipo}.pdf", ['fecha' => $fecha]) }}" data-accion="bajar">
                    <i class="fas fa-file-pdf"></i> PDF</button>
            </div>
        </div>

        <div class="codigos">
            @foreach ($codigos as $codigo)
                <div class="codigo" data-codigo="{{ $codigo }}">
                    <b>{{ $codigo }}</b>
                    <p></p>
                    <button type="button" class="btn" data-accion="imprimir"
                        data-url="{{ route("ventanilla.{$tipo}.imprimir", ['fecha' => $fecha, 'codigo' => $codigo]) }}">
                        <i class="fas fa-print"></i> Imprimir</button>
                </div>
            @endforeach
        </div>

        <div id="mensaje" role="status"></div>

        <div class="tabla captura">
            <table>
                <thead>
                    <tr>
                        <th>No.</th><th>No. Recibo</th><th>Código</th><th>Banco</th><th>Fecha de pago</th>
                        <th class="num">{{ $config['monto'] }}</th><th>Presentación</th><th></th>
                    </tr>
                </thead>
                <tbody id="filas"></tbody>
                <tfoot>
                    <tr><td colspan="5">TOTAL</td><td class="num" id="total"></td><td colspan="2"></td></tr>
                </tfoot>
            </table>
        </div>
        <p class="sub" style="margin-top:8px">
            <b>Enter</b> pasa al siguiente campo y en Presentación guarda el registro. <b>Esc</b> cancela la edición.
        </p>
    </div>

    <template id="lectura">
        <tr>
            <td class="num"></td>
            <td data-c="no_recibo"></td><td data-c="codigo"></td><td data-c="banco"></td>
            <td data-c="fecha_pago"></td><td data-c="subtotal" class="num"></td><td data-c="presentacion"></td>
            <td class="botones">
                <button type="button" class="icono" data-hacer="editar" title="Editar" aria-label="Editar"><i class="fas fa-pencil-alt"></i></button>
                <button type="button" class="icono rojo" data-hacer="eliminar" title="Eliminar" aria-label="Eliminar"><i class="fas fa-trash"></i></button>
            </td>
        </tr>
    </template>

    <template id="edicion">
        <tr class="editando">
            <td class="num"></td>
            <td><input name="no_recibo" inputmode="numeric" maxlength="20" autocomplete="off" aria-label="No. Recibo"></td>
            <td><select name="codigo" aria-label="Código"><option value=""></option>
                @foreach ($codigos as $codigo)<option>{{ $codigo }}</option>@endforeach</select></td>
            <td><select name="banco" aria-label="Banco"><option value=""></option>
                @foreach (config('ventanilla.bancos') as $banco)<option>{{ $banco }}</option>@endforeach</select></td>
            <td><input name="fecha_pago" type="date" max="{{ $fecha }}" aria-label="Fecha de pago"></td>
            <td><input name="subtotal" inputmode="decimal" maxlength="16" autocomplete="off" class="num" aria-label="{{ $config['monto'] }}"></td>
            <td><input name="presentacion" maxlength="30" autocomplete="off" aria-label="Presentación"></td>
            <td class="botones">
                <button type="button" class="icono verde" data-hacer="guardar" title="Guardar (Enter)" aria-label="Guardar"><i class="fas fa-check"></i></button>
                <button type="button" class="icono" data-hacer="cancelar" title="Cancelar (Esc)" aria-label="Cancelar"><i class="fas fa-times"></i></button>
            </td>
        </tr>
    </template>

    @include('ventanilla.control.imprimir-script')
    <script>
        (() => {
            const CAMPOS = ['no_recibo', 'codigo', 'banco', 'fecha_pago', 'subtotal', 'presentacion'];
            const cuerpo = document.getElementById('filas');
            const mensaje = document.getElementById('mensaje');
            const lempiras = n => 'L ' + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const campo = (tr, nombre) => tr.querySelector(`[name=${nombre}]`);
            const clonar = id => document.getElementById(id).content.firstElementChild.cloneNode(true);

            /* Cada <tr> guarda su registro en tr.registro; la fila nueva, siempre al final, lo tiene en null */

            function filaLectura(registro) {
                const tr = clonar('lectura');
                tr.registro = registro;
                tr.querySelectorAll('[data-c]').forEach(td => {
                    const valor = registro[td.dataset.c];
                    td.textContent = td.dataset.c === 'subtotal' ? lempiras(valor)
                        : td.dataset.c === 'fecha_pago' ? valor.split('-').reverse().join('/') : valor;
                });
                return tr;
            }

            function filaEdicion(registro, inicial = registro ?? {}) {
                const tr = clonar('edicion');
                tr.registro = registro;
                CAMPOS.forEach(c => campo(tr, c).value = inicial[c] ?? '');
                if (!registro) tr.classList.add('nueva');
                return tr;
            }

            const filaNueva = () => cuerpo.querySelector('.nueva');
            // El monto se acepta escrito con comas: 1,250.50
            const leer = tr => Object.fromEntries(CAMPOS.map(c => {
                const valor = campo(tr, c).value.trim();
                return [c, c === 'subtotal' ? valor.replace(/[,\s]/g, '') : valor];
            }));
            const cambiada = tr => {
                const datos = leer(tr);
                return tr.registro
                    ? CAMPOS.some(c => c === 'subtotal' ? Number(datos[c]) !== Number(tr.registro[c]) : datos[c] !== tr.registro[c])
                    // Código, banco y fecha vienen copiados del anterior: solos no cuentan como captura
                    : Boolean(datos.no_recibo || datos.subtotal || datos.presentacion);
            };
            const pendientes = () => [...cuerpo.querySelectorAll('.editando')].filter(cambiada);

            function resumir() {
                const suma = {};
                let total = 0;
                [...cuerpo.rows].forEach((tr, i) => {
                    tr.cells[0].textContent = i + 1;
                    if (!tr.registro) return;
                    const monto = Number(tr.registro.subtotal);
                    const s = suma[tr.registro.codigo] ??= { n: 0, monto: 0 };
                    s.n++; s.monto += monto; total += monto;
                });
                document.querySelectorAll('.codigo').forEach(c => {
                    const s = suma[c.dataset.codigo];
                    c.querySelector('p').textContent = s ? `${s.n} · ${lempiras(s.monto)}` : @js($config['vacio']);
                });
                document.getElementById('total').textContent = lempiras(total);
            }

            function avisar(tipo, lineas = []) {
                mensaje.replaceChildren();
                if (!lineas.length) return;
                const div = Object.assign(document.createElement('div'), { className: `aviso ${tipo}` });
                lineas.forEach(t => div.append(Object.assign(document.createElement('div'), { textContent: t })));
                mensaje.append(div);
            }

            /** Devuelve la respuesta, o null si falló (el error ya quedó en pantalla). */
            async function enviar(filas, eliminados, tr) {
                try {
                    const r = await fetch(@js(route("ventanilla.{$tipo}.guardar")), {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: JSON.stringify({ fecha_corte: @js($fecha), filas, eliminados }),
                    });

                    if (r.status === 422) {
                        const { errors } = await r.json();
                        const malos = Object.keys(errors).map(clave => tr && campo(tr, clave.split('.').pop())).filter(Boolean);
                        malos.forEach(e => e.classList.add('mal'));
                        malos[0]?.focus();
                        avisar('error', Object.values(errors).map(textos => textos[0]));
                        return null;
                    }
                    if (r.status === 419 || r.status === 401) {
                        avisar('error', ['Su sesión venció. Recargue la página e inicie sesión de nuevo.']);
                        return null;
                    }
                    if (!r.ok) throw new Error(r.status);

                    return await r.json();
                } catch {
                    avisar('error', ['No se pudo guardar. Revise la conexión e intente de nuevo; lo escrito sigue en pantalla.']);
                    return null;
                }
            }

            async function guardar(tr) {
                if (tr.guardando) return false;
                tr.guardando = true;
                tr.querySelectorAll('.mal').forEach(e => e.classList.remove('mal'));

                const datos = leer(tr);
                const respuesta = await enviar([{ id: tr.registro?.id ?? null, ...datos }], [], tr);
                tr.guardando = false;
                if (!respuesta) return false;

                const esNueva = !tr.registro;
                tr.replaceWith(filaLectura({ ...datos, id: respuesta.ids[0] }));
                if (esNueva) {
                    cuerpo.append(filaEdicion(null, { codigo: datos.codigo, banco: datos.banco, fecha_pago: datos.fecha_pago }));
                }
                resumir();
                campo(filaNueva(), 'no_recibo').focus();
                avisar('ojo', respuesta.repetidos.map(n => `Guardado, pero revise: el recibo ${n} está registrado más de una vez.`));
                return true;
            }

            /** Guarda lo que esté a medio editar. false si algo no se pudo guardar. */
            async function guardarPendientes() {
                for (const tr of pendientes()) if (!await guardar(tr)) return false;
                return true;
            }

            function cancelar(tr) {
                avisar();
                if (tr.registro) {
                    tr.replaceWith(filaLectura(tr.registro));
                } else {
                    tr.replaceWith(filaEdicion(null));
                }
                resumir();
                campo(filaNueva(), 'no_recibo').focus();
            }

            async function editar(tr) {
                // Una fila guardada en edición a la vez; la que estaba abierta se guarda o se cierra
                const abierta = cuerpo.querySelector('.editando:not(.nueva)');
                if (abierta) {
                    if (cambiada(abierta)) { if (!await guardar(abierta)) return; }
                    else abierta.replaceWith(filaLectura(abierta.registro));
                }
                const edicion = filaEdicion(tr.registro);
                tr.replaceWith(edicion);
                resumir();
                campo(edicion, 'no_recibo').select();
            }

            async function eliminar(tr) {
                if (!confirm(`¿Eliminar el recibo ${tr.registro.no_recibo}?`)) return;
                if (!await enviar([], [tr.registro.id])) return;
                tr.remove();
                avisar();
                resumir();
            }

            const acciones = { guardar, cancelar, editar, eliminar };
            cuerpo.addEventListener('click', e => {
                const boton = e.target.closest('[data-hacer]');
                if (boton) acciones[boton.dataset.hacer](boton.closest('tr'));
            });

            cuerpo.addEventListener('keydown', e => {
                const tr = e.target.closest('.editando');
                if (!tr || e.target.closest('button')) return;
                if (e.key === 'Escape') return cancelar(tr);
                if (e.key !== 'Enter') return;

                e.preventDefault();
                const siguiente = CAMPOS[CAMPOS.indexOf(e.target.name) + 1];
                if (!siguiente) return guardar(tr);
                campo(tr, siguiente).focus();
                campo(tr, siguiente).select?.();
            });

            // Imprimir y exportar salen de lo guardado
            document.querySelectorAll('[data-accion]').forEach(b => b.addEventListener('click', async () => {
                if (!await guardarPendientes()) return;
                b.dataset.accion === 'imprimir' ? imprimirFormato(b.dataset.url) : location.assign(b.dataset.url);
            }));
            window.addEventListener('beforeunload', e => { if (pendientes().length) e.preventDefault(); });

            cuerpo.append(...@js($registros).map(filaLectura), filaEdicion(null));
            resumir();
            campo(filaNueva(), 'no_recibo').focus();
        })();
    </script>
</x-app-layout>

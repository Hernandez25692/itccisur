{{--
    Formulario compartido de crear y editar una publicación.
    Variables: $publicacion (null al crear) y $fechaSugerida (solo al crear, desde la vista calendario).
--}}
@include('calendario_editorial.show-styles')
@include('calendario_editorial.form-styles')

@php
    $pub = $publicacion ?? null;
    $esNueva = $pub === null;
    $usuario = auth()->user();
    $esAdmin = !$esNueva && $usuario->hasRole('admin_ti');
    $modelo = \App\Models\CalendarioEditorial::class;

    $tipos = [
        'EN VIVO' => ['fa-solid fa-tower-broadcast', 'En vivo'],
        'IMAGEN' => ['fa-regular fa-image', 'Imagen'],
        'CARRUSEL' => ['fa-regular fa-images', 'Carrusel'],
        'HISTORIA' => ['fa-solid fa-mobile-screen', 'Historia'],
        'VIDEO' => ['fa-solid fa-video', 'Video'],
    ];
    $estados = ['pendiente' => 'Pendiente', 'publicado' => 'Publicado', 'reprogramado' => 'Reprogramado', 'cancelado' => 'Cancelado'];

    // Si el formulario volvió con errores, las casillas salen de lo enviado (aunque se hayan desmarcado todas)
    $conOld = session()->hasOldInput();
    $redesMarcadas = $conOld ? (array) old('publicar_en', []) : ($pub?->publicar_en ?? []);
    $tiposMarcados = $conOld ? (array) old('contenido', []) : ($pub?->contenido ?? []);

    $fecha = old('fecha_publicacion', $pub?->fecha_publicacion?->format('Y-m-d') ?? ($fechaSugerida ?? null));
    $hora = old('hora', $pub?->hora ? substr($pub->hora, 0, 5) : null); // MySQL la devuelve con segundos
    try {
        $dia = $fecha ? $modelo::DIAS[\Carbon\Carbon::parse($fecha)->dayOfWeekIso - 1] : null;
    } catch (\Throwable) {
        $dia = null;
    }

    // Después de guardar se vuelve a donde estaba: listado (con filtros), calendario o el detalle
    $previa = url()->previous();
    $rutaPrevia = parse_url($previa, PHP_URL_PATH);
    $rutasValidas = array_filter([
        parse_url(route('calendario-editorial.index'), PHP_URL_PATH),
        parse_url(route('calendario-editorial.calendar'), PHP_URL_PATH),
        $pub ? parse_url(route('calendario-editorial.show', $pub), PHP_URL_PATH) : null,
    ]);
    $porDefecto = $pub ? route('calendario-editorial.show', $pub) : route('calendario-editorial.index');
    $volver = old('volver', in_array($rutaPrevia, $rutasValidas, true) ? $previa : $porDefecto);

    $adjuntos = $pub ? $pub->adjuntos->sortBy('id')->values() : collect();
    $imagenes = $adjuntos->filter(fn ($a) => str_starts_with((string) $a->mime_type, 'image/'))->values();
    $otros = $adjuntos->reject(fn ($a) => str_starts_with((string) $a->mime_type, 'image/'))->values();

    $invalido = fn (string $campo) => $errors->has($campo) ? 'aria-invalid=true' : '';
@endphp

<div class="ed-detail">
    {{-- ================= Cabecera ================= --}}
    <header class="ed-mast">
        <div class="ed-mast-grid" aria-hidden="true"></div>
        <div class="ed-mast-main">
            <div class="ed-mast-text">
                <p class="ed-imprint">
                    <a href="{{ route('calendario-editorial.index') }}">Calendario editorial</a>
                    <span aria-hidden="true">/</span>
                    @if ($esNueva)
                        Nueva
                    @else
                        <a href="{{ route('calendario-editorial.show', $pub) }}">Publicación #{{ $pub->id }}</a>
                        <span aria-hidden="true">/</span> Editar
                    @endif
                </p>
                <h1>{{ $esNueva ? 'Nueva publicación' : 'Editar publicación' }}</h1>
                <p class="ed-mast-meta">
                    @if ($esNueva)
                        <span><i class="fa-regular fa-circle-question" aria-hidden="true"></i> Se guarda como pendiente hasta que TI la marque como publicada.</span>
                    @else
                        <span class="ed-state" data-state="{{ $pub->estado }}">{{ $estados[$pub->estado] ?? ucfirst($pub->estado) }}</span>
                        <span>{{ \Illuminate\Support\Str::limit($pub->tema, 110) }}</span>
                    @endif
                </p>
            </div>
        </div>
        <nav class="ed-mast-nav" aria-label="Navegación">
            <a href="{{ $volver }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver sin guardar</a>
        </nav>
    </header>

    <x-flash class="ed-flash !mb-0" />

    <form method="POST" id="formPublicacion" enctype="multipart/form-data"
        action="{{ $esNueva ? route('calendario-editorial.store') : route('calendario-editorial.update', $pub) }}">
        @csrf
        @unless ($esNueva)
            @method('PUT')
        @endunless
        <input type="hidden" name="volver" value="{{ $volver }}">

        <div class="f-body">
            <div class="f-main">
                {{-- ================= Contenido ================= --}}
                <section class="ed-card f-contenido" aria-labelledby="fTituloContenido">
                    <div class="ed-card-head">
                        <h2 id="fTituloContenido"><i class="fa-solid fa-align-left" aria-hidden="true"></i> Contenido</h2>
                    </div>
                    <div class="f-campos">
                        <div class="f-campo">
                            <label for="fTema" class="f-label">Tema <span class="f-req">*</span></label>
                            <textarea id="fTema" name="tema" rows="2" required class="f-input" {{ $invalido('tema') }}
                                placeholder="Ej.: Invitación a la capacitación en facturación electrónica">{{ old('tema', $pub?->tema) }}</textarea>
                            @error('tema')<p class="f-error">{{ $message }}</p>@enderror
                            <p class="f-ayuda">Nombre interno con el que aparece en la agenda y el calendario.</p>
                        </div>

                        <div class="f-campo">
                            <label for="fArea" class="f-label">Área <small>(opcional)</small></label>
                            <select id="fArea" name="area" class="f-input" {{ $invalido('area') }}>
                                <option value="">Sin área</option>
                                @foreach ($modelo::AREAS as $area)
                                    <option value="{{ $area }}" @selected(old('area', $pub?->area) === $area)>{{ $area }}</option>
                                @endforeach
                                {{-- Registros viejos con un área que ya no está en la lista --}}
                                @if ($pub?->area && !in_array($pub->area, $modelo::AREAS, true))
                                    <option value="{{ $pub->area }}" @selected(old('area', $pub->area) === $pub->area)>{{ $pub->area }}</option>
                                @endif
                            </select>
                            @error('area')<p class="f-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="f-campo">
                            <label for="fTexto" class="f-label">Texto de la publicación <small>(lo que se pega en la red)</small></label>
                            <textarea id="fTexto" name="encabezado" rows="9" class="f-input" {{ $invalido('encabezado') }}
                                placeholder="Copy con emojis, hashtags y llamado a la acción">{{ old('encabezado', $pub?->encabezado) }}</textarea>
                            @error('encabezado')<p class="f-error">{{ $message }}</p>@enderror
                            <p class="f-contador" id="fContador"><strong></strong><em></em></p>
                        </div>

                        <div class="f-campo">
                            <label for="fEtiquetas" class="f-label">Etiquetar a <small>(páginas o cuentas)</small></label>
                            <input id="fEtiquetas" type="text" name="etiquetas" class="f-input" {{ $invalido('etiquetas') }}
                                value="{{ old('etiquetas', $pub?->etiquetas) }}" placeholder="@SAR Honduras, @Alcaldía de Choluteca">
                            @error('etiquetas')<p class="f-error">{{ $message }}</p>@enderror
                            <p class="f-ayuda">Separe con comas.</p>
                        </div>
                    </div>
                </section>

                {{-- ================= Arte y archivos ================= --}}
                <section class="ed-card f-arte" aria-labelledby="fTituloArte">
                    <div class="ed-card-head">
                        <h2 id="fTituloArte"><i class="fa-regular fa-image" aria-hidden="true"></i> Arte y archivos</h2>
                        @if ($adjuntos->isNotEmpty())
                            <span class="ed-card-sub" id="fCuentaAdjuntos">{{ $adjuntos->count() }} {{ $adjuntos->count() === 1 ? 'archivo' : 'archivos' }}</span>
                        @endif
                    </div>

                    @if ($imagenes->isNotEmpty())
                        <ol class="f-actuales" id="fImagenes" aria-label="Imágenes cargadas, en orden">
                            @foreach ($imagenes as $adjunto)
                                <li class="f-actual">
                                    <span class="ed-thumb-n">{{ $loop->iteration }}</span>
                                    <a href="{{ route('calendario-editorial.adjuntos.show', $adjunto) }}" target="_blank" rel="noopener" title="{{ $adjunto->nombre_original }}">
                                        <img src="{{ route('calendario-editorial.adjuntos.show', $adjunto) }}" alt="{{ $adjunto->nombre_original }}" loading="lazy"
                                            onerror="this.replaceWith(Object.assign(document.createElement('span'), { className: 'ed-img-error', textContent: '⚠️ No se pudo cargar' }))">
                                    </a>
                                    <span class="f-actual-nombre">{{ $adjunto->nombre_original }}</span>
                                    <button type="button" class="f-quitar" title="Eliminar {{ $adjunto->nombre_original }}" aria-label="Eliminar {{ $adjunto->nombre_original }}"
                                        data-url="{{ route('calendario-editorial.adjuntos.destroy', $adjunto) }}" data-nombre="{{ $adjunto->nombre_original }}">
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                    </button>
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    @if ($otros->isNotEmpty())
                        <ul class="f-otros">
                            @foreach ($otros as $adjunto)
                                <li class="ed-file">
                                    <span class="ed-file-icon"><i class="fa-regular {{ str_contains((string) $adjunto->mime_type, 'pdf') ? 'fa-file-pdf' : (str_contains((string) $adjunto->mime_type, 'video') ? 'fa-file-video' : 'fa-file') }}" aria-hidden="true"></i></span>
                                    <a class="ed-file-name" href="{{ route('calendario-editorial.adjuntos.show', $adjunto) }}" target="_blank" rel="noopener">
                                        <strong>{{ $adjunto->nombre_original }}</strong>
                                        <small>{{ number_format(($adjunto->tamano ?? 0) / 1024, 1) }} KB</small>
                                    </a>
                                    <button type="button" class="f-quitar" title="Eliminar {{ $adjunto->nombre_original }}" aria-label="Eliminar {{ $adjunto->nombre_original }}"
                                        data-url="{{ route('calendario-editorial.adjuntos.destroy', $adjunto) }}" data-nombre="{{ $adjunto->nombre_original }}">
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <label class="f-dropzone">
                        <i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>
                        <span><strong>Elija archivos</strong> o arrástrelos aquí</span>
                        <span class="f-ayuda">Imágenes, video, PDF, Office o ZIP · hasta 20 MB cada uno</span>
                        <input type="file" name="adjuntos[]" id="fArchivos" multiple
                            accept="image/*,video/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar">
                    </label>
                    <ul class="f-nuevos" id="fNuevos" aria-live="polite"></ul>
                    @if ($errors->has('adjuntos') || $errors->has('adjuntos.*'))
                        <p class="f-error">{{ $errors->first('adjuntos') ?: $errors->first('adjuntos.*') }} Vuelva a elegir los archivos.</p>
                    @endif
                    <p class="f-ayuda" style="margin-top:.5rem">
                        Las imágenes se muestran en el orden en que se cargan{{ $esNueva ? '' : ', después de las que ya tiene' }}.
                    </p>
                </section>
            </div>

            <div class="f-aside">
                {{-- ================= Programación ================= --}}
                <section class="ed-card f-prog" aria-labelledby="fTituloProg">
                    <div class="ed-card-head">
                        <h2 id="fTituloProg"><i class="fa-regular fa-calendar" aria-hidden="true"></i> Programación</h2>
                    </div>
                    <div class="f-campos">
                        <div class="f-fila">
                            <div class="f-campo">
                                <label for="fFecha" class="f-label">Fecha <span class="f-req">*</span></label>
                                <input id="fFecha" type="date" name="fecha_publicacion" value="{{ $fecha }}" required class="f-input"
                                    {{ $invalido('fecha_publicacion') }} @if ($esNueva) data-min-hoy @endif>
                                @error('fecha_publicacion')<p class="f-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="f-campo">
                                <label for="fHora" class="f-label">Hora <small>(opcional)</small></label>
                                <input id="fHora" type="time" name="hora" value="{{ $hora }}" class="f-input" {{ $invalido('hora') }}>
                                @error('hora')<p class="f-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="f-fila">
                            <div class="f-campo">
                                <span class="f-label">Día</span>
                                <div class="f-derivado"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> <span id="fDia">{{ $dia ?? '—' }}</span></div>
                            </div>
                            <div class="f-campo">
                                <label for="fSemana" class="f-label">Semana del mes</label>
                                <input id="fSemana" type="number" name="semana" min="1" max="53" inputmode="numeric" class="f-input" {{ $invalido('semana') }}
                                    value="{{ old('semana', $pub?->semana) }}">
                                @error('semana')<p class="f-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <p class="f-ayuda">El día sale de la fecha. La semana se sugiere sola; cámbiela solo si la numeran distinto.</p>
                    </div>
                </section>

                {{-- ================= Redes y formato ================= --}}
                <section class="ed-card f-redes" aria-labelledby="fTituloRedes">
                    <div class="ed-card-head">
                        <h2 id="fTituloRedes"><i class="fa-solid fa-share-nodes" aria-hidden="true"></i> Dónde y cómo</h2>
                    </div>

                    <p class="f-subtitulo" id="fRedesTitulo">Redes</p>
                    <div class="f-opciones" role="group" aria-labelledby="fRedesTitulo">
                        @foreach ($modelo::REDES as $red)
                            <label class="f-opcion">
                                <input type="checkbox" name="publicar_en[]" value="{{ $red }}" @checked(in_array($red, $redesMarcadas, true))>
                                <x-red-social :red="$red" />
                                <span class="f-opcion-nombre">{{ $modelo::NOMBRES_REDES[$red] ?? $red }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('publicar_en.*')<p class="f-error">{{ $message }}</p>@enderror

                    <p class="f-subtitulo" id="fTiposTitulo">Formato</p>
                    <div class="f-opciones f-opciones-chicas" role="group" aria-labelledby="fTiposTitulo">
                        @foreach ($modelo::TIPOS_CONTENIDO as $tipo)
                            <label class="f-opcion">
                                <input type="checkbox" name="contenido[]" value="{{ $tipo }}" @checked(in_array($tipo, $tiposMarcados, true))>
                                <i class="{{ $tipos[$tipo][0] ?? 'fa-regular fa-file' }}" aria-hidden="true"></i>
                                <span class="f-opcion-nombre">{{ $tipos[$tipo][1] ?? $tipo }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('contenido.*')<p class="f-error">{{ $message }}</p>@enderror
                </section>

                {{-- ================= Notas ================= --}}
                <section class="ed-card f-notas" aria-labelledby="fTituloNotas">
                    <div class="ed-card-head">
                        <h2 id="fTituloNotas"><i class="fa-regular fa-comment" aria-hidden="true"></i> Indicaciones</h2>
                    </div>
                    <div class="f-campo">
                        <label for="fComentario" class="f-label">Para el equipo <small>(no se publica)</small></label>
                        <textarea id="fComentario" name="comentario" rows="3" class="f-input" {{ $invalido('comentario') }}
                            placeholder="Ej.: usar la portada en Facebook y la historia en Instagram">{{ old('comentario', $pub?->comentario) }}</textarea>
                        @error('comentario')<p class="f-error">{{ $message }}</p>@enderror
                    </div>
                </section>

                {{-- ================= Control de TI ================= --}}
                @if ($esAdmin)
                    <section class="ed-card f-admin" aria-labelledby="fTituloAdmin">
                        <div class="ed-card-head">
                            <h2 id="fTituloAdmin"><i class="fa-solid fa-user-shield" aria-hidden="true"></i> Control de TI</h2>
                        </div>
                        <div class="f-campos">
                            <div class="f-campo">
                                <span class="f-label" id="fEstadoTitulo">Estado</span>
                                <div class="f-estados" role="radiogroup" aria-labelledby="fEstadoTitulo">
                                    @foreach ($estados as $valor => $nombre)
                                        <label class="f-estado" data-state="{{ $valor }}">
                                            <input type="radio" name="estado" value="{{ $valor }}" @checked(old('estado', $pub->estado) === $valor)>
                                            {{ $nombre }}
                                        </label>
                                    @endforeach
                                </div>
                                @error('estado')<p class="f-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="f-campo">
                                <label for="fEnlace" class="f-label">Enlace de la publicación</label>
                                <input id="fEnlace" type="text" name="enlace" inputmode="url" class="f-input" {{ $invalido('enlace') }}
                                    value="{{ old('enlace', $pub->enlace) }}" placeholder="https://www.facebook.com/…">
                                @error('enlace')<p class="f-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="f-campo">
                                <label for="fNotaAdmin" class="f-label">Nota administrativa <small>(solo TI y gerencia)</small></label>
                                <textarea id="fNotaAdmin" name="nota_admin" rows="3" class="f-input" {{ $invalido('nota_admin') }}>{{ old('nota_admin', $pub->nota_admin) }}</textarea>
                                @error('nota_admin')<p class="f-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>
                @endif
            </div>
        </div>

        <div class="f-acciones">
            <p><span class="f-req">*</span> Obligatorio{{ $esNueva ? ' · Se guardará como pendiente' : '' }}</p>
            <div class="f-acciones-botones">
                <a href="{{ $volver }}" class="ed-btn ed-btn-linea">Cancelar</a>
                <button type="submit" class="ed-btn ed-btn-navy" id="fGuardar">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                    <span>{{ $esNueva ? 'Guardar publicación' : 'Guardar cambios' }}</span>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    (() => {
        const form = document.getElementById('formPublicacion');
        const MAX_BYTES = 20 * 1024 * 1024; // igual que la validación del servidor

        // ---------- Día y semana del mes desde la fecha ----------
        // Semanas de lunes a domingo; la que tiene el día 1 es la semana 1. La semana solo se sugiere.
        const fecha = document.getElementById('fFecha');
        const semana = document.getElementById('fSemana');
        const diaTexto = document.getElementById('fDia');
        const DIAS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
        const leerFecha = (v) => { if (!v) return null; const [a, m, d] = v.split('-').map(Number); return new Date(a, m - 1, d); };
        const semanaDelMes = (f) => Math.ceil((f.getDate() + (new Date(f.getFullYear(), f.getMonth(), 1).getDay() + 6) % 7) / 7);

        if (fecha.hasAttribute('data-min-hoy')) {
            // Fecha local (toISOString usa UTC: en Honduras, después de las 6 pm daba el día siguiente)
            const ahora = new Date();
            const hoy = [ahora.getFullYear(), String(ahora.getMonth() + 1).padStart(2, '0'), String(ahora.getDate()).padStart(2, '0')].join('-');
            fecha.min = hoy;
            if (!fecha.value) fecha.value = hoy;
        }

        let fechaAnterior = leerFecha(fecha.value);
        function completarDesdeFecha() {
            const f = leerFecha(fecha.value);
            if (!f) { diaTexto.textContent = '—'; return; }
            const sugeridaAntes = fechaAnterior ? String(semanaDelMes(fechaAnterior)) : '';
            if (!semana.value || semana.value === sugeridaAntes) semana.value = semanaDelMes(f);
            diaTexto.textContent = DIAS[(f.getDay() + 6) % 7];
            fechaAnterior = f;
        }
        fecha.addEventListener('change', completarDesdeFecha);
        completarDesdeFecha();

        // ---------- Contador de caracteres (X admite 280) ----------
        const texto = document.getElementById('fTexto');
        const contador = document.getElementById('fContador');
        const redX = form.querySelector('input[name="publicar_en[]"][value="X"]');
        function contar() {
            const n = [...texto.value].length;
            const supera = !!redX?.checked && n > 280;
            contador.querySelector('strong').textContent = `${n} ${n === 1 ? 'carácter' : 'caracteres'}`;
            contador.querySelector('em').textContent = supera ? 'Supera los 280 que permite X' : '';
            contador.toggleAttribute('data-aviso', supera);
        }
        texto.addEventListener('input', contar);
        redX?.addEventListener('change', contar);
        contar();

        // ---------- Archivos nuevos: se acumulan en el orden elegido y se pueden quitar ----------
        const archivos = document.getElementById('fArchivos');
        const lista = document.getElementById('fNuevos');
        const zona = archivos.closest('.f-dropzone');
        let seleccion = new DataTransfer();
        const tamano = (b) => b >= 1048576 ? `${(b / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(b / 1024))} KB`;

        function pintarNuevos() {
            lista.replaceChildren(...[...seleccion.files].map((archivo, i) => {
                const li = document.createElement('li');
                li.className = 'f-nuevo';
                if (archivo.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.alt = '';
                    img.src = URL.createObjectURL(archivo);
                    img.onload = () => URL.revokeObjectURL(img.src);
                    li.append(img);
                } else {
                    li.append(Object.assign(document.createElement('span'), { className: 'f-nuevo-icono', innerHTML: '<i class="fa-regular fa-file" aria-hidden="true"></i>' }));
                }
                const nombre = Object.assign(document.createElement('span'), { textContent: archivo.name, title: archivo.name });
                const detalle = document.createElement('small');
                if (archivo.size > MAX_BYTES) {
                    li.dataset.error = '';
                    detalle.textContent = `${tamano(archivo.size)} · supera 20 MB`;
                } else {
                    detalle.textContent = `Nuevo · ${tamano(archivo.size)}`;
                }
                const quitar = Object.assign(document.createElement('button'), {
                    type: 'button', className: 'f-quitar', title: 'Quitar de la lista', innerHTML: '<i class="fa-solid fa-xmark" aria-hidden="true"></i>',
                });
                quitar.setAttribute('aria-label', `Quitar ${archivo.name}`);
                quitar.onclick = () => {
                    const resto = new DataTransfer();
                    [...seleccion.files].forEach((f, j) => { if (j !== i) resto.items.add(f); });
                    seleccion = resto;
                    archivos.files = seleccion.files;
                    pintarNuevos();
                };
                li.append(nombre, detalle, quitar);
                return li;
            }));
        }

        archivos.addEventListener('change', () => {
            const repetido = (f) => [...seleccion.files].some((s) => s.name === f.name && s.size === f.size && s.lastModified === f.lastModified);
            [...archivos.files].forEach((f) => { if (!repetido(f)) seleccion.items.add(f); });
            archivos.files = seleccion.files;
            pintarNuevos();
        });
        ['dragenter', 'dragover'].forEach((ev) => zona.addEventListener(ev, () => zona.classList.add('is-over')));
        ['dragleave', 'drop'].forEach((ev) => zona.addEventListener(ev, () => zona.classList.remove('is-over')));

        // ---------- Eliminar adjuntos ya guardados (sin recargar: no se pierde lo editado) ----------
        form.querySelectorAll('.f-quitar[data-url]').forEach((boton) => {
            boton.addEventListener('click', async () => {
                if (!confirm(`¿Eliminar "${boton.dataset.nombre}"?\n\nSe borra en este momento, aunque después no guarde los cambios.`)) return;
                boton.disabled = true;
                try {
                    const respuesta = await fetch(boton.dataset.url, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                    });
                    if (!respuesta.ok) throw new Error(respuesta.status);
                    const item = boton.closest('li');
                    const contenedor = item.parentElement;
                    item.remove();
                    // Renumera las imágenes que quedan
                    contenedor.querySelectorAll('.ed-thumb-n').forEach((n, i) => { n.textContent = i + 1; });
                    if (!contenedor.children.length) contenedor.remove();
                    const cuenta = document.getElementById('fCuentaAdjuntos');
                    if (cuenta) {
                        const total = form.querySelectorAll('.f-quitar[data-url]').length;
                        cuenta.textContent = total ? `${total} ${total === 1 ? 'archivo' : 'archivos'}` : '';
                    }
                } catch (e) {
                    boton.disabled = false;
                    alert('No se pudo eliminar el archivo. Intente de nuevo.');
                }
            });
        });

        // ---------- Guardar: avisar si se sale sin guardar y evitar doble envío ----------
        // Los obligatorios y la fecha mínima los valida el navegador antes de llegar aquí.
        let cambios = false;
        form.addEventListener('input', () => { cambios = true; });
        form.addEventListener('change', () => { cambios = true; });
        window.addEventListener('beforeunload', (e) => {
            if (cambios) { e.preventDefault(); e.returnValue = ''; }
        });

        form.addEventListener('submit', (e) => {
            if ([...seleccion.files].some((f) => f.size > MAX_BYTES)) {
                e.preventDefault();
                alert('Hay archivos de más de 20 MB. Quítelos de la lista antes de guardar.');
                zona.scrollIntoView({ block: 'center', behavior: 'smooth' });
                return;
            }
            cambios = false;
            const boton = document.getElementById('fGuardar');
            boton.disabled = true;
            boton.querySelector('span').textContent = 'Guardando…';
        });
    })();
</script>

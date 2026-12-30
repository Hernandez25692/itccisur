<x-app-layout>
    @include('calendario_editorial.show-styles')

    @php
        $pub = $calendarioEditorial;
        $usuario = auth()->user();
        $puedeEditar = $pub->puedeEditar($usuario);
        $esAdmin = $usuario->hasRole('admin_ti');
        $veNotaAdmin = $usuario->hasAnyRole(['admin_ti', 'gerencia']);

        $estados = [
            'publicado' => 'Publicado',
            'pendiente' => 'Pendiente',
            'reprogramado' => 'Reprogramado',
            'cancelado' => 'Cancelado',
        ];
        $tipos = [
            'EN VIVO' => ['fa-solid fa-tower-broadcast', 'En vivo'],
            'IMAGEN' => ['fa-regular fa-image', 'Imagen'],
            'CARRUSEL' => ['fa-regular fa-images', 'Carrusel'],
            'HISTORIA' => ['fa-solid fa-mobile-screen', 'Historia'],
            'VIDEO' => ['fa-solid fa-video', 'Video'],
        ];

        // MySQL devuelve la hora como 14:00:00
        $hora = $pub->hora ? \Carbon\Carbon::parse($pub->hora)->translatedFormat('g:i a') : null;
        $fechaLarga = ucfirst($pub->fecha_publicacion->translatedFormat('l j \d\e F \d\e Y'));

        // Solo las pendientes tienen plazo: vencida, hoy, mañana o dentro de la semana
        $dias = (int) today()->diffInDays($pub->fecha_publicacion->copy()->startOfDay(), false);
        $plazo = match (true) {
            $pub->estado !== 'pendiente' => null,
            $dias < 0 => ['vencida', 'Vencida hace ' . abs($dias) . (abs($dias) === 1 ? ' día' : ' días')],
            $dias === 0 => ['hoy', 'Se publica hoy'],
            $dias === 1 => ['pronto', 'Se publica mañana'],
            $dias <= 7 => ['pronto', "Faltan {$dias} días"],
            default => null,
        };

        $encabezado = trim((string) $pub->encabezado);
        $etiquetas = collect(preg_split('/[,;\n]+/', (string) $pub->etiquetas))
            ->map(fn ($e) => trim($e))
            ->filter()
            ->values();

        // Orden en que se agregaron (el id crece con cada archivo subido)
        $adjuntos = $pub->adjuntos->sortBy('id')->values();
        $imagenes = $adjuntos->filter(fn ($a) => str_starts_with((string) $a->mime_type, 'image/'))->values();
        $otros = $adjuntos->reject(fn ($a) => str_starts_with((string) $a->mime_type, 'image/'))->values();
        // Registros muy viejos: solo tienen la columna adjunto_path, sin fila en adjuntos
        $soloPrincipal = $adjuntos->isEmpty() && $pub->adjunto_path;
        $galeria = $imagenes->map(fn ($a) => [
            'url' => route('calendario-editorial.adjuntos.show', $a),
            'nombre' => $a->nombre_original,
        ])->values();

        // "Volver" regresa al listado o al calendario con los filtros que traía
        $previa = url()->previous();
        $rutaPrevia = parse_url($previa, PHP_URL_PATH);
        $volver = match ($rutaPrevia) {
            parse_url(route('calendario-editorial.calendar'), PHP_URL_PATH) => [$previa, 'Calendario'],
            parse_url(route('calendario-editorial.index'), PHP_URL_PATH) => [$previa, 'Agenda'],
            default => [route('calendario-editorial.index'), 'Agenda'],
        };

        $sinImagen = "this.replaceWith(Object.assign(document.createElement('span'), { className: 'ed-img-error', textContent: '⚠️ No se pudo cargar la imagen' }))";
    @endphp

    <div class="ed-detail">
        {{-- ================= Cabecera ================= --}}
        <header class="ed-mast">
            <div class="ed-mast-grid" aria-hidden="true"></div>

            <div class="ed-mast-main">
                <div class="ed-mast-text">
                    <p class="ed-imprint">
                        <a href="{{ route('calendario-editorial.index') }}">Calendario editorial</a>
                        <span aria-hidden="true">/</span> Publicación #{{ $pub->id }}
                    </p>
                    <h1>{{ $pub->tema }}</h1>

                    <p class="ed-mast-meta">
                        <span class="ed-state" data-state="{{ $pub->estado }}">{{ $estados[$pub->estado] ?? ucfirst($pub->estado) }}</span>
                        @if ($plazo)
                            <span class="ed-plazo" data-plazo="{{ $plazo[0] }}">
                                <i class="fa-regular fa-clock" aria-hidden="true"></i> {{ $plazo[1] }}
                            </span>
                        @endif
                        <span>
                            <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                            {{ $fechaLarga }}@if ($hora) · {{ $hora }}@endif
                        </span>
                        @if ($pub->area)
                            <span><i class="fa-solid fa-tag" aria-hidden="true"></i> {{ $pub->area }}</span>
                        @endif
                    </p>
                </div>

                @if ($puedeEditar || ($esAdmin && $pub->estado !== 'publicado'))
                    <div class="ed-mast-actions">
                        @if ($puedeEditar)
                            <a href="{{ route('calendario-editorial.edit', $pub) }}" class="ed-btn ed-btn-light">
                                <i class="fa-solid fa-pen" aria-hidden="true"></i> Editar
                            </a>
                        @endif
                        @if ($esAdmin && $pub->estado !== 'publicado')
                            <form method="POST" action="{{ route('calendario-editorial.publicar', $pub) }}" id="publicarForm">
                                @csrf
                                <input type="hidden" name="enlace" id="publicarEnlace">
                                <button type="button" onclick="confirmarPublicacion()" class="ed-btn ed-btn-gold">
                                    <i class="fa-solid fa-check" aria-hidden="true"></i> Marcar como publicado
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>

            <nav class="ed-mast-nav" aria-label="Navegación entre publicaciones">
                <a href="{{ $volver[0] }}">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ $volver[1] }}
                </a>
                <div class="ed-pager">
                    @if ($anterior)
                        <a href="{{ route('calendario-editorial.show', $anterior) }}" rel="prev" title="{{ $anterior->tema }}">
                            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i> Anterior
                            <small>{{ $anterior->fecha_publicacion->translatedFormat('j M') }}</small>
                        </a>
                    @else
                        <span class="is-off"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i> Anterior</span>
                    @endif
                    @if ($siguiente)
                        <a href="{{ route('calendario-editorial.show', $siguiente) }}" rel="next" title="{{ $siguiente->tema }}">
                            <small>{{ $siguiente->fecha_publicacion->translatedFormat('j M') }}</small>
                            Siguiente <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                        </a>
                    @else
                        <span class="is-off">Siguiente <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></span>
                    @endif
                </div>
            </nav>
        </header>

        <x-flash class="ed-flash !mb-0" />

        @if ($plazo && $plazo[0] === 'vencida')
            <div class="ed-aviso" role="status">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <div>
                    Estaba programada para el {{ $pub->fecha_publicacion->format('d/m/Y') }} y sigue pendiente.
                    @if ($esAdmin)
                        Si ya salió, márquela como publicada; si no, cambie la fecha o el estado en Editar.
                    @endif
                </div>
            </div>
        @endif

        <div class="ed-body">
            {{-- ================= Columna principal: la pieza ================= --}}
            <div class="ed-main">
                <section class="ed-card" aria-labelledby="tituloArte">
                    <div class="ed-card-head">
                        <h2 id="tituloArte"><i class="fa-regular fa-image" aria-hidden="true"></i> Arte</h2>
                        @if ($imagenes->count() > 1)
                            <span class="ed-card-sub">{{ $imagenes->count() }} imágenes, en el orden en que se cargaron</span>
                        @endif
                    </div>

                    @if ($imagenes->isNotEmpty())
                        <button type="button" class="ed-cover" onclick="abrirGaleria(0)" aria-label="Ver en grande: {{ $imagenes[0]->nombre_original }}">
                            <img src="{{ $galeria[0]['url'] }}" alt="{{ $imagenes[0]->nombre_original }}" onerror="{{ $sinImagen }}">
                            <span class="ed-cover-zoom"><i class="fa-solid fa-expand" aria-hidden="true"></i> Ver en grande</span>
                        </button>
                        <div class="ed-cover-caption">
                            <span>{{ $imagenes[0]->nombre_original }}</span>
                            @if ($imagenes->count() > 1)
                                <span>1 de {{ $imagenes->count() }}</span>
                            @endif
                        </div>

                        @if ($imagenes->count() > 1)
                            <ol class="ed-thumbs">
                                @foreach ($imagenes as $adjunto)
                                    <li>
                                        <button type="button" onclick="abrirGaleria({{ $loop->index }})"
                                            title="{{ $loop->iteration }}. {{ $adjunto->nombre_original }}"
                                            aria-label="Ver imagen {{ $loop->iteration }}: {{ $adjunto->nombre_original }}">
                                            <img src="{{ $galeria[$loop->index]['url'] }}" alt="" loading="lazy" onerror="{{ $sinImagen }}">
                                            <span class="ed-thumb-n">{{ $loop->iteration }}</span>
                                        </button>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    @else
                        <div class="ed-empty">
                            Esta publicación todavía no tiene imágenes.
                            @if ($puedeEditar)
                                <a href="{{ route('calendario-editorial.edit', $pub) }}">Agregarlas desde Editar</a>
                            @endif
                        </div>
                    @endif
                </section>

                <section class="ed-card" aria-labelledby="tituloTexto">
                    <div class="ed-card-head">
                        <h2 id="tituloTexto"><i class="fa-solid fa-align-left" aria-hidden="true"></i> Texto de la publicación</h2>
                        @if ($encabezado !== '')
                            <button type="button" class="ed-btn-ghost" id="copiarTexto" onclick="copiarTexto()">
                                <i class="fa-regular fa-copy" aria-hidden="true"></i> <span>Copiar texto</span>
                            </button>
                        @endif
                    </div>

                    @if ($encabezado !== '')
                        <div class="ed-copy">{{ $encabezado }}</div>
                    @else
                        <div class="ed-empty">Todavía no tiene texto.</div>
                    @endif

                    @if ($etiquetas->isNotEmpty())
                        <div class="ed-tags">
                            <span class="ed-label">Etiquetar a</span>
                            @foreach ($etiquetas as $etiqueta)
                                <span class="ed-tag">{{ $etiqueta }}</span>
                            @endforeach
                        </div>
                    @endif
                </section>

                @if ($otros->isNotEmpty() || $soloPrincipal)
                    <section class="ed-card" aria-labelledby="tituloArchivos">
                        <div class="ed-card-head">
                            <h2 id="tituloArchivos"><i class="fa-solid fa-paperclip" aria-hidden="true"></i> Otros archivos</h2>
                        </div>

                        <ul class="ed-files">
                            @foreach ($otros as $adjunto)
                                @php
                                    $url = route('calendario-editorial.adjuntos.show', $adjunto);
                                    $mime = (string) $adjunto->mime_type;
                                    $icono = match (true) {
                                        str_contains($mime, 'pdf') => 'fa-regular fa-file-pdf',
                                        str_contains($mime, 'video') => 'fa-regular fa-file-video',
                                        str_contains($mime, 'word') => 'fa-regular fa-file-word',
                                        str_contains($mime, 'sheet') || str_contains($mime, 'excel') => 'fa-regular fa-file-excel',
                                        str_contains($mime, 'zip') || str_contains($mime, 'rar') => 'fa-regular fa-file-zipper',
                                        default => 'fa-regular fa-file',
                                    };
                                @endphp
                                <li class="ed-file">
                                    <span class="ed-file-icon"><i class="{{ $icono }}" aria-hidden="true"></i></span>
                                    <button type="button" onclick="mostrarPreview(@js($url), @js($mime), @js($adjunto->nombre_original))">
                                        <strong>{{ $adjunto->nombre_original }}</strong>
                                        <small>
                                            {{ strtoupper(pathinfo($adjunto->nombre_original, PATHINFO_EXTENSION)) }}
                                            · {{ number_format(($adjunto->tamano ?? 0) / 1024, 1) }} KB
                                        </small>
                                    </button>
                                    <a href="{{ $url }}" target="_blank" rel="noopener">Abrir</a>
                                </li>
                            @endforeach

                            @if ($soloPrincipal)
                                <li class="ed-file">
                                    <span class="ed-file-icon"><i class="fa-regular fa-file" aria-hidden="true"></i></span>
                                    <span class="ed-file-name"><strong>{{ $pub->adjunto_nombre ?: 'Archivo adjunto' }}</strong></span>
                                    <a href="{{ route('calendario-editorial.adjunto-principal', $pub) }}" target="_blank" rel="noopener">Abrir</a>
                                </li>
                            @endif
                        </ul>
                    </section>
                @endif
            </div>

            {{-- ================= Columna lateral: ficha ================= --}}
            <aside class="ed-aside">
                <section class="ed-card" aria-labelledby="tituloFicha">
                    <div class="ed-card-head">
                        <h2 id="tituloFicha"><i class="fa-regular fa-rectangle-list" aria-hidden="true"></i> Ficha</h2>
                    </div>

                    <dl class="ed-ficha">
                        <div>
                            <dt>Fecha</dt>
                            <dd>{{ $fechaLarga }}</dd>
                        </div>
                        <div>
                            <dt>Hora</dt>
                            <dd>{!! $hora ? e($hora) : '<span class="ed-vacio">Sin hora</span>' !!}</dd>
                        </div>
                        <div>
                            <dt>Semana</dt>
                            <dd>{!! $pub->semana ? 'Semana ' . e($pub->semana) . ' del mes' : '<span class="ed-vacio">—</span>' !!}</dd>
                        </div>
                        <div>
                            <dt>Área</dt>
                            <dd>{!! $pub->area ? e($pub->area) : '<span class="ed-vacio">Sin área</span>' !!}</dd>
                        </div>
                        <div>
                            <dt>Contenido</dt>
                            <dd>
                                @if (!empty($pub->contenido))
                                    <span class="ed-chips">
                                        @foreach ($pub->contenido as $tipo)
                                            <span class="ed-chip">
                                                <i class="{{ $tipos[$tipo][0] ?? 'fa-regular fa-file' }}" aria-hidden="true"></i>
                                                {{ $tipos[$tipo][1] ?? ucfirst(strtolower($tipo)) }}
                                            </span>
                                        @endforeach
                                    </span>
                                @else
                                    <span class="ed-vacio">Sin indicar</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Redes</dt>
                            <dd>
                                @if (!empty($pub->publicar_en))
                                    <span class="ed-chips">
                                        @foreach ($pub->publicar_en as $red)
                                            <span class="ed-chip">
                                                <x-red-social :red="$red" />
                                                {{ \App\Models\CalendarioEditorial::NOMBRES_REDES[$red] ?? ucfirst(strtolower($red)) }}
                                            </span>
                                        @endforeach
                                    </span>
                                @else
                                    <span class="ed-vacio">Sin indicar</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Enlace</dt>
                            <dd>
                                @if ($pub->enlace)
                                    <a href="{{ $pub->enlace }}" target="_blank" rel="noopener noreferrer" class="ed-link" title="{{ $pub->enlace }}">
                                        <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                        <span>{{ preg_replace('#^https?://(www\.)?#i', '', $pub->enlace) }}</span>
                                    </a>
                                @else
                                    <span class="ed-vacio">Aún sin enlace</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </section>

                @if ($pub->comentario || ($pub->nota_admin && $veNotaAdmin))
                    <section class="ed-card" aria-labelledby="tituloNotas">
                        <div class="ed-card-head">
                            <h2 id="tituloNotas"><i class="fa-regular fa-comment" aria-hidden="true"></i> Notas</h2>
                        </div>
                        @if ($pub->comentario)
                            <div class="ed-nota">
                                <span class="ed-label">Indicaciones</span>
                                <p>{{ trim($pub->comentario) }}</p>
                            </div>
                        @endif
                        @if ($pub->nota_admin && $veNotaAdmin)
                            <div class="ed-nota ed-nota-admin">
                                <span class="ed-label">Nota administrativa · solo TI y gerencia</span>
                                <p>{{ trim($pub->nota_admin) }}</p>
                            </div>
                        @endif
                    </section>
                @endif

                <section class="ed-card" aria-labelledby="tituloSeguimiento">
                    <div class="ed-card-head">
                        <h2 id="tituloSeguimiento"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Seguimiento</h2>
                    </div>
                    <ol class="ed-timeline">
                        <li>
                            <strong>Creada</strong> por {{ $pub->creador?->name ?? 'usuario no registrado' }}
                            <time datetime="{{ $pub->created_at->toIso8601String() }}">{{ $pub->created_at->format('d/m/Y H:i') }}</time>
                        </li>
                        @if ($pub->estado === 'publicado')
                            <li data-tipo="publicado">
                                <strong>Publicada</strong>@if ($pub->publicadoPor) por {{ $pub->publicadoPor->name }}@endif
                                @if ($pub->fecha_publicado)
                                    <time datetime="{{ $pub->fecha_publicado->toIso8601String() }}">{{ $pub->fecha_publicado->format('d/m/Y H:i') }}</time>
                                @endif
                            </li>
                        @endif
                        @if ($pub->updated_at->ne($pub->created_at))
                            <li>
                                <strong>Última modificación</strong>
                                <time datetime="{{ $pub->updated_at->toIso8601String() }}">{{ $pub->updated_at->format('d/m/Y H:i') }}</time>
                            </li>
                        @endif
                    </ol>
                </section>
            </aside>
        </div>
    </div>

    {{-- Visor: galería de imágenes (‹ ›, teclado, deslizar) o un archivo suelto (PDF, video).
         Va fuera de .ed-detail: ese contenedor usa container queries y no debe encerrar un elemento fijo. --}}
    <div id="previewModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-2 sm:p-4"
        role="dialog" aria-modal="true" aria-labelledby="previewTitulo">
        <div class="flex max-h-[95vh] w-full max-w-5xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl">
            <div class="flex items-center justify-between gap-3 border-b border-gray-200 px-4 py-3">
                <div class="min-w-0">
                    <h3 id="previewTitulo" class="truncate text-base font-semibold text-gray-900 sm:text-lg">Vista previa</h3>
                    <p id="previewContador" class="hidden text-xs font-medium text-gray-500"></p>
                </div>
                <div class="flex shrink-0 items-center gap-3">
                    <a id="previewDescargar" href="#" download title="Descargar"
                        class="text-sm font-medium text-blue-600 hover:underline">
                        <i class="fa-solid fa-download" aria-hidden="true"></i>
                        <span class="hidden sm:inline">Descargar</span>
                    </a>
                    <a id="previewAbrir" href="#" target="_blank" rel="noopener"
                        class="hidden text-sm font-medium text-blue-600 hover:underline sm:inline">Abrir en otra pestaña</a>
                    <button type="button" id="previewCerrar" onclick="cerrarPreview()" class="rounded text-gray-500 hover:text-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500" aria-label="Cerrar">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div id="previewEscenario" class="relative flex min-h-[40vh] flex-1 items-center justify-center overflow-auto bg-gray-50 p-3 sm:p-6">
                <div id="previewContent" class="flex w-full items-center justify-center"></div>

                <button type="button" id="previewAnterior" onclick="moverGaleria(-1)" aria-label="Imagen anterior" title="Anterior (←)"
                    class="hidden absolute left-2 top-1/2 h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-gray-800 shadow-lg ring-1 ring-gray-200 hover:bg-white disabled:cursor-not-allowed disabled:opacity-30 sm:left-4">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>
                <button type="button" id="previewSiguiente" onclick="moverGaleria(1)" aria-label="Imagen siguiente" title="Siguiente (→)"
                    class="hidden absolute right-2 top-1/2 h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-gray-800 shadow-lg ring-1 ring-gray-200 hover:bg-white disabled:cursor-not-allowed disabled:opacity-30 sm:right-4">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            </div>

            {{-- Tira de miniaturas para saltar a cualquier imagen --}}
            <div id="previewTira" class="hidden gap-2 overflow-x-auto border-t border-gray-200 bg-white p-3"></div>
        </div>
    </div>

    <script>
        const GALERIA = @json($galeria);
        const TEXTO_PUBLICACION = @js($encabezado);
        let indiceGaleria = -1; // -1: se está viendo un archivo suelto (PDF, video)

        const visor = {
            modal: document.getElementById('previewModal'),
            contenido: document.getElementById('previewContent'),
            titulo: document.getElementById('previewTitulo'),
            contador: document.getElementById('previewContador'),
            abrir: document.getElementById('previewAbrir'),
            descargar: document.getElementById('previewDescargar'),
            anterior: document.getElementById('previewAnterior'),
            siguiente: document.getElementById('previewSiguiente'),
            tira: document.getElementById('previewTira'),
            escenario: document.getElementById('previewEscenario'),
        };

        function avisoArchivo() {
            return '<div class="text-center text-sm text-red-700 py-10">⚠️ No se pudo cargar el archivo.<br>' +
                '<span class="text-gray-500">Puede que no esté en el servidor o que la carpeta no tenga permiso de lectura.</span></div>';
        }

        function enlacesArchivo(url, nombre) {
            visor.abrir.href = url;
            visor.descargar.href = url;
            visor.descargar.download = nombre || '';
        }

        function abrirModal(url, nombre) {
            visor.titulo.textContent = nombre || 'Vista previa';
            enlacesArchivo(url, nombre);
            visor.modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            document.getElementById('previewCerrar').focus({ preventScroll: true });
        }

        function navegacionVisible(visible) {
            const varias = visible && GALERIA.length > 1;
            visor.anterior.classList.toggle('hidden', !varias);
            visor.anterior.classList.toggle('flex', varias);
            visor.siguiente.classList.toggle('hidden', !varias);
            visor.siguiente.classList.toggle('flex', varias);
            visor.tira.classList.toggle('hidden', !varias);
            visor.tira.classList.toggle('flex', varias);
            visor.contador.classList.toggle('hidden', !varias);
            visor.contenido.classList.toggle('px-12', varias);
            visor.contenido.classList.toggle('sm:px-16', varias);
        }

        function armarTira() {
            if (visor.tira.childElementCount) return;
            GALERIA.forEach((item, i) => {
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.title = `${i + 1}. ${item.nombre}`;
                boton.className = 'relative h-14 w-14 shrink-0 overflow-hidden rounded-md bg-gray-100 opacity-60 transition hover:opacity-100';
                boton.onclick = () => irAImagen(i);
                const img = document.createElement('img');
                img.src = item.url;
                img.alt = '';
                img.loading = 'lazy';
                img.className = 'h-full w-full object-cover';
                img.onerror = () => img.replaceWith(Object.assign(document.createElement('span'), { className: 'flex h-full w-full items-center justify-center text-lg', textContent: '⚠️' }));
                boton.appendChild(img);
                visor.tira.appendChild(boton);
            });
        }

        function mostrarImagenActual() {
            const item = GALERIA[indiceGaleria];
            visor.titulo.textContent = item.nombre;
            enlacesArchivo(item.url, item.nombre);
            visor.contador.textContent = `Imagen ${indiceGaleria + 1} de ${GALERIA.length}`;
            visor.anterior.disabled = indiceGaleria === 0;
            visor.siguiente.disabled = indiceGaleria === GALERIA.length - 1;

            const cargando = document.createElement('p');
            cargando.className = 'absolute text-sm text-gray-400';
            cargando.textContent = 'Cargando…';

            const img = document.createElement('img');
            img.alt = item.nombre;
            img.className = 'max-h-[62vh] w-auto max-w-full rounded-lg opacity-0 transition-opacity duration-200';
            img.onload = () => { img.classList.remove('opacity-0'); cargando.remove(); };
            img.onerror = () => { visor.contenido.innerHTML = avisoArchivo(); };

            visor.contenido.replaceChildren(cargando, img);
            img.src = item.url;

            [...visor.tira.children].forEach((boton, i) => {
                const activa = i === indiceGaleria;
                boton.classList.toggle('opacity-60', !activa);
                boton.classList.toggle('ring-2', activa);
                boton.classList.toggle('ring-blue-500', activa);
                if (activa) boton.scrollIntoView({ block: 'nearest', inline: 'center' });
            });

            // Precarga la anterior y la siguiente para que el cambio sea inmediato
            [indiceGaleria - 1, indiceGaleria + 1]
                .filter((i) => i >= 0 && i < GALERIA.length)
                .forEach((i) => { new Image().src = GALERIA[i].url; });
        }

        function abrirGaleria(indice) {
            indiceGaleria = indice;
            armarTira();
            navegacionVisible(true);
            abrirModal(GALERIA[indice].url, GALERIA[indice].nombre);
            mostrarImagenActual();
        }

        function irAImagen(indice) {
            if (indiceGaleria < 0 || indice < 0 || indice >= GALERIA.length || indice === indiceGaleria) return;
            indiceGaleria = indice;
            mostrarImagenActual();
        }

        function moverGaleria(paso) {
            irAImagen(indiceGaleria + paso);
        }

        // Archivo suelto (PDF, video u otro): sin navegación
        function mostrarPreview(url, mimeType, nombre) {
            mimeType = mimeType || '';
            indiceGaleria = -1;
            navegacionVisible(false);
            visor.contenido.innerHTML = '';

            if (mimeType.includes('video')) {
                const video = document.createElement('video');
                video.controls = true;
                video.className = 'max-h-[70vh] w-full rounded-lg';
                video.src = url;
                video.onerror = () => { visor.contenido.innerHTML = avisoArchivo(); };
                visor.contenido.appendChild(video);
            } else if (mimeType.includes('pdf')) {
                const iframe = document.createElement('iframe');
                iframe.src = url;
                iframe.className = 'h-[70vh] w-full rounded-lg';
                visor.contenido.appendChild(iframe);
            } else {
                visor.contenido.innerHTML = '<div class="text-center text-gray-500 py-6"><p>No hay vista previa para este tipo de archivo.</p></div>';
            }

            abrirModal(url, nombre);
        }

        function cerrarPreview() {
            visor.modal.classList.add('hidden');
            visor.contenido.innerHTML = '';
            document.body.style.overflow = '';
            indiceGaleria = -1;
        }

        visor.modal.addEventListener('click', (e) => {
            if (e.target === visor.modal) cerrarPreview();
        });

        document.addEventListener('keydown', (e) => {
            if (visor.modal.classList.contains('hidden')) return;
            if (e.key === 'Escape') cerrarPreview();
            if (e.key === 'ArrowRight') { e.preventDefault(); moverGaleria(1); }
            if (e.key === 'ArrowLeft') { e.preventDefault(); moverGaleria(-1); }
        });

        // Deslizar con el dedo en el teléfono
        let toqueInicioX = null;
        visor.escenario.addEventListener('touchstart', (e) => { toqueInicioX = e.changedTouches[0].clientX; }, { passive: true });
        visor.escenario.addEventListener('touchend', (e) => {
            if (toqueInicioX === null) return;
            const distancia = e.changedTouches[0].clientX - toqueInicioX;
            toqueInicioX = null;
            if (Math.abs(distancia) > 50) moverGaleria(distancia < 0 ? 1 : -1);
        });

        // Copiar el texto para pegarlo en la red social. El servidor es http (no https), donde el
        // navegador no permite navigator.clipboard: en ese caso se copia con un textarea oculto.
        function copiarTexto() {
            const boton = document.getElementById('copiarTexto');
            const etiqueta = boton.querySelector('span');
            const listo = (ok) => {
                etiqueta.textContent = ok ? '¡Copiado!' : 'No se pudo copiar';
                boton.classList.toggle('is-ok', ok);
                setTimeout(() => { etiqueta.textContent = 'Copiar texto'; boton.classList.remove('is-ok'); }, 1800);
            };
            const copiaManual = () => {
                const area = Object.assign(document.createElement('textarea'), { value: TEXTO_PUBLICACION, readOnly: true });
                area.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
                document.body.appendChild(area);
                area.select();
                let ok = false;
                try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
                area.remove();
                return ok;
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(TEXTO_PUBLICACION).then(() => listo(true), () => listo(copiaManual()));
            } else {
                listo(copiaManual());
            }
        }
    </script>

    @if ($esAdmin && $pub->estado !== 'publicado')
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            // Marca como publicado y, de paso, pide el enlace (opcional) para no tener que entrar a Editar
            function confirmarPublicacion() {
                Swal.fire({
                    title: '¿Marcar como publicado?',
                    text: 'Quedará registrado con su usuario y la fecha y hora de ahora.',
                    icon: 'question',
                    input: 'text',
                    inputLabel: 'Enlace de la publicación (opcional)',
                    inputPlaceholder: 'https://www.facebook.com/…',
                    inputValue: @js((string) $pub->enlace),
                    inputAttributes: { inputmode: 'url', autocomplete: 'off', spellcheck: 'false' },
                    inputValidator: (valor) => {
                        valor = valor.trim();
                        if (valor && !/^(https?:\/\/)?[^\s.]+\.[^\s]{2,}$/i.test(valor)) {
                            return 'Escriba un enlace válido o déjelo vacío.';
                        }
                    },
                    showCancelButton: true,
                    confirmButtonText: 'Sí, marcar como publicado',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#16a34a',
                    cancelButtonColor: '#6b7280',
                    reverseButtons: true,
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('publicarEnlace').value = (result.value || '').trim();
                        document.getElementById('publicarForm').submit();
                    }
                });
            }
        </script>
    @endif
</x-app-layout>

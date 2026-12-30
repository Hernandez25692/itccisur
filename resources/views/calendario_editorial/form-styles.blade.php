<style>
    /* Formulario de crear/editar. Usa la cabecera y las tarjetas de show-styles (.ed-detail, .ed-mast, .ed-card). */

    /* En pantalla angosta las dos columnas se deshacen y las tarjetas se ordenan con "order" */
    .f-body { display: grid; grid-template-columns: minmax(0, 1fr); align-items: start; gap: 1rem; margin-top: 1rem; }
    .f-main, .f-aside { display: contents; }
    .f-prog { order: 1; } .f-contenido { order: 2; } .f-redes { order: 3; } .f-arte { order: 4; }
    .f-notas { order: 5; } .f-admin { order: 6; }

    @container (min-width: 58rem) {
        .f-body { grid-template-columns: minmax(0, 1.6fr) minmax(19rem, 1fr); }
        .f-main, .f-aside { display: grid; gap: 1rem; min-width: 0; }
    }

    /* ---------- Campos ---------- */
    .f-campos { display: grid; gap: 1rem; }
    .f-fila { display: grid; grid-template-columns: repeat(auto-fit, minmax(9.5rem, 1fr)); gap: 1rem; }
    .f-campo { display: grid; gap: .35rem; min-width: 0; }

    .f-label { color: #26394d; font-size: .82rem; font-weight: 600; }
    .f-label .f-req { color: #b91c1c; }
    .f-label small { color: var(--ed-muted); font-weight: 400; }

    .ed-detail .f-input {
        width: 100%;
        min-height: 2.65rem;
        padding: .55rem .75rem;
        border: 1px solid #cfd6dc;
        border-radius: 6px;
        background-color: #fff;
        color: var(--ed-ink);
        font-size: .92rem;
        box-shadow: none;
    }

    .ed-detail textarea.f-input { min-height: 0; line-height: 1.55; resize: vertical; }
    .ed-detail select.f-input { padding-right: 2.25rem; }
    .ed-detail .f-input::placeholder { color: #9aa6b2; }

    .ed-detail .f-input:focus {
        border-color: #94661b;
        outline: none;
        box-shadow: 0 0 0 3px #e9c77955;
    }

    .ed-detail .f-input[aria-invalid='true'] { border-color: #dc2626; background-color: #fffafa; }

    .f-ayuda { color: var(--ed-muted); font-size: .75rem; line-height: 1.4; }
    .f-error { color: #b91c1c; font-size: .78rem; font-weight: 600; }

    .f-derivado {
        display: flex;
        align-items: center;
        gap: .5rem;
        min-height: 2.65rem;
        padding: .55rem .75rem;
        border: 1px dashed #cfd6dc;
        border-radius: 6px;
        background: var(--ed-paper);
        color: #26394d;
        font-size: .92rem;
    }

    .f-derivado i { color: #b08a3a; }

    .f-contador { display: flex; justify-content: space-between; gap: .75rem; color: var(--ed-muted); font-size: .75rem; }
    .f-contador[data-aviso] strong { color: #b45309; }

    /* ---------- Selección de redes y tipos ---------- */
    .f-opciones { display: grid; grid-template-columns: repeat(auto-fill, minmax(8.25rem, 1fr)); gap: .5rem; }
    .f-opciones-chicas { grid-template-columns: repeat(auto-fill, minmax(7rem, 1fr)); }

    .f-opcion {
        position: relative;
        display: flex;
        align-items: center;
        gap: .6rem;
        min-height: 3rem;
        padding: .5rem .7rem;
        border: 1px solid #d5dce2;
        border-radius: 7px;
        background: #fff;
        cursor: pointer;
        user-select: none;
        transition: border-color .12s, background-color .12s, box-shadow .12s;
    }

    .f-opcion:hover { border-color: #b8c3cc; background: #fafbfa; }
    .f-opcion input { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    .f-opcion .red-logo { font-size: 1.45rem; }
    .f-opcion > i { width: 1.2rem; color: var(--ed-muted); font-size: 1rem; text-align: center; }
    .f-opcion span.f-opcion-nombre { min-width: 0; color: #26394d; font-size: .84rem; font-weight: 600; }

    .f-opcion::after {
        position: absolute;
        top: -.4rem;
        right: -.4rem;
        display: none;
        place-items: center;
        width: 1.15rem;
        height: 1.15rem;
        border-radius: 50%;
        background: var(--ed-navy);
        color: var(--ed-gold);
        font: 900 .6rem/1 'Font Awesome 6 Free';
        content: '\f00c';
    }

    .f-opcion:has(input:checked) {
        border-color: var(--ed-navy);
        background: #f3f6f9;
        box-shadow: inset 0 0 0 1px var(--ed-navy);
    }

    .f-opcion:has(input:checked)::after { display: grid; }
    .f-opcion:has(input:checked) > i { color: var(--ed-navy); }
    .f-opcion:has(input:focus-visible) { outline: 2px solid #94661b; outline-offset: 2px; }

    .f-subtitulo {
        margin: 1.1rem 0 .55rem;
        color: var(--ed-muted);
        font-size: .7rem;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
    }

    .f-subtitulo:first-child { margin-top: 0; }

    /* ---------- Estado (solo admin) ---------- */
    .f-estados { display: grid; grid-template-columns: repeat(auto-fit, minmax(7.5rem, 1fr)); gap: .4rem; }

    .f-estado {
        display: flex;
        align-items: center;
        gap: .45rem;
        min-height: 2.5rem;
        padding: .4rem .65rem;
        border: 1px solid #d5dce2;
        border-radius: 6px;
        cursor: pointer;
        font-size: .84rem;
        font-weight: 600;
    }

    .f-estado input { position: absolute; opacity: 0; pointer-events: none; }
    .f-estado::before { width: .55rem; height: .55rem; border-radius: 50%; background: var(--state-dot); content: ''; }
    .f-estado:has(input:checked) { border-color: var(--state-dot); background: var(--state-bg); color: var(--state-ink); box-shadow: inset 0 0 0 1px var(--state-dot); }
    .f-estado:has(input:focus-visible) { outline: 2px solid #94661b; outline-offset: 2px; }

    /* ---------- Adjuntos ---------- */
    .f-actuales { display: grid; grid-template-columns: repeat(auto-fill, minmax(6.5rem, 1fr)); gap: .6rem; margin: 0 0 .9rem; padding: 0; list-style: none; }

    .f-actual {
        position: relative;
        overflow: hidden;
        border: 1px solid var(--ed-line);
        border-radius: 6px;
        background: #eef1f3;
        aspect-ratio: 1;
    }

    .f-actual img { width: 100%; height: 100%; object-fit: cover; }
    .f-actual .ed-thumb-n { z-index: 1; }

    .f-actual-nombre {
        position: absolute;
        inset: auto 0 0;
        overflow: hidden;
        padding: .2rem .4rem;
        background: #10263cc7;
        color: #fff;
        font-size: .66rem;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .f-quitar {
        position: absolute;
        z-index: 1;
        top: .3rem;
        right: .3rem;
        display: grid;
        place-items: center;
        width: 1.75rem;
        height: 1.75rem;
        border: 0;
        border-radius: 50%;
        background: #ffffffeb;
        color: #b91c1c;
        font-size: .78rem;
        cursor: pointer;
        box-shadow: 0 1px 3px #0003;
    }

    .f-quitar:hover { background: #b91c1c; color: #fff; }
    .f-quitar[disabled] { opacity: .5; cursor: wait; }
    .f-otros { display: grid; gap: .45rem; margin: 0 0 .9rem; padding: 0; list-style: none; }
    .f-otros .ed-file { padding-right: .5rem; }

    /* En filas (otros archivos y archivos nuevos) el botón va en línea, no flotando sobre la miniatura */
    .ed-file button.f-quitar,
    .f-nuevo button.f-quitar {
        position: static;
        flex: 0 0 auto;
        width: 1.9rem;
        height: 1.9rem;
        border: 1px solid #f3c4c4;
        border-radius: 50%;
        background: #fff;
        box-shadow: none;
        text-align: center;
    }

    .ed-file button.f-quitar:hover,
    .f-nuevo button.f-quitar:hover { background: #b91c1c; color: #fff; }

    .f-dropzone {
        position: relative;
        display: grid;
        place-items: center;
        gap: .35rem;
        padding: 1.35rem 1rem;
        border: 2px dashed #c6d0d8;
        border-radius: 8px;
        background: #fafbfa;
        color: var(--ed-muted);
        font-size: .84rem;
        text-align: center;
        cursor: pointer;
        transition: border-color .12s, background-color .12s;
    }

    .f-dropzone:hover, .f-dropzone.is-over { border-color: #b08a3a; background: #fdf8ec; }
    .f-dropzone:has(input:focus-visible) { outline: 2px solid #94661b; outline-offset: 2px; }
    .f-dropzone > i { color: #b08a3a; font-size: 1.5rem; }
    .f-dropzone strong { color: var(--ed-ink); }
    .f-dropzone input { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }

    .f-nuevos { display: grid; gap: .4rem; margin: .7rem 0 0; padding: 0; list-style: none; }
    .f-nuevos:empty { display: none; }

    .f-nuevo {
        display: flex;
        align-items: center;
        gap: .6rem;
        padding: .4rem .55rem;
        border: 1px solid var(--ed-line);
        border-radius: 6px;
        font-size: .82rem;
    }

    .f-nuevo img, .f-nuevo .f-nuevo-icono { flex-shrink: 0; width: 2.4rem; height: 2.4rem; border-radius: 4px; object-fit: cover; }
    .f-nuevo .f-nuevo-icono { display: grid; place-items: center; background: var(--ed-paper); color: var(--ed-muted); }
    .f-nuevo span { min-width: 0; flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .f-nuevo span.f-nuevo-icono { flex: 0 0 2.4rem; }
    .f-nuevo small { flex-shrink: 0; color: var(--ed-muted); }
    .f-nuevo[data-error] { border-color: #f3c4c4; background: #fff6f6; }
    .f-nuevo[data-error] small { color: #b91c1c; font-weight: 600; }

    /* ---------- Barra de acciones ---------- */
    .f-acciones {
        position: sticky;
        z-index: 5;
        bottom: 0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .75rem 1rem;
        margin-top: 1rem;
        padding: .8rem clamp(.9rem, 2.4cqi, 1.5rem);
        border: 1px solid var(--ed-line);
        border-radius: 8px;
        background: #ffffffee;
        backdrop-filter: blur(6px);
        box-shadow: 0 -6px 18px -12px #10263c55;
    }

    .f-acciones p { margin: 0; color: var(--ed-muted); font-size: .78rem; }
    .f-acciones-botones { display: flex; flex-wrap: wrap; gap: .6rem; margin-left: auto; }
    .ed-btn-navy { background: var(--ed-navy); color: #fff; }
    .ed-btn-navy:hover { background: #1a3a5c; }
    .ed-btn-navy[disabled] { opacity: .7; cursor: wait; }
    .ed-btn-linea { border-color: #cfd6dc; background: #fff; color: var(--ed-ink); }
    .ed-btn-linea:hover { background: var(--ed-paper); }

    @container (max-width: 36rem) {
        .f-acciones p { display: none; }
        .f-acciones-botones { width: 100%; }
        .f-acciones-botones > * { flex: 1 1 auto; }
    }
</style>

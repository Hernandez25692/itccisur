<style>
    /* Detalle de publicación: misma línea visual que el listado (index-styles) */
    .ed-detail {
        --ed-ink: #10263c;
        --ed-navy: #102943;
        --ed-gold: #e9c779;
        --ed-muted: #506274;
        --ed-line: #e0e5e9;
        --ed-paper: #f6f7f5;
        max-width: 84rem;
        margin-inline: auto;
        color: var(--ed-ink);
        container-type: inline-size;
    }

    .ed-detail :focus-visible { outline: 2px solid #94661b; outline-offset: 2px; }

    /* ---------- Cabecera ---------- */
    .ed-mast {
        position: relative;
        overflow: hidden;
        isolation: isolate;
        border-radius: 14px 14px 5px 5px;
        background: var(--ed-navy);
        color: #fff;
    }

    .ed-mast-grid {
        position: absolute;
        z-index: -1;
        inset: 0 0 0 auto;
        width: 42%;
        background-image: linear-gradient(90deg, transparent, #e9c7791c),
            repeating-linear-gradient(90deg, #d0b16a2e 0 1px, transparent 1px 48px),
            repeating-linear-gradient(0deg, #d0b16a2e 0 1px, transparent 1px 48px);
        background-position: right top;
        mask-image: linear-gradient(90deg, transparent, #000 45%);
        pointer-events: none;
    }

    .ed-mast-main {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1.25rem 2rem;
        padding: 1.6rem clamp(1rem, 3.4cqi, 2.5rem) 1.4rem;
    }

    .ed-mast-text { flex: 1 1 30rem; min-width: 0; }

    .ed-imprint {
        margin: 0 0 .6rem;
        color: var(--ed-gold);
        font-size: .69rem;
        font-weight: 700;
        letter-spacing: .15em;
        text-transform: uppercase;
    }

    .ed-imprint a { color: inherit; }
    .ed-imprint a:hover { text-decoration: underline; }
    .ed-imprint span { margin-inline: .3rem; color: #aab9c8; }

    .ed-mast h1 {
        margin: 0;
        color: #fff;
        font: 400 clamp(1.45rem, 3.3cqi, 2.35rem)/1.15 Georgia, serif;
        letter-spacing: -.02em;
        overflow-wrap: anywhere;
    }

    .ed-mast-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .55rem .9rem;
        margin: .95rem 0 0;
        color: #cbd7e3;
        font-size: .84rem;
    }

    .ed-mast-meta > span { display: inline-flex; align-items: center; gap: .4rem; }
    .ed-mast-meta > span > i { color: #9fb3c7; }

    .ed-state {
        padding: .2rem .6rem;
        border-radius: 999px;
        background: var(--state-bg);
        color: var(--state-ink);
        font-size: .78rem;
        font-weight: 700;
    }

    .ed-state::before {
        width: .5rem;
        height: .5rem;
        border-radius: 50%;
        background: var(--state-dot);
        content: '';
    }

    .ed-detail [data-state='publicado'] { --state-bg: #dcf5e8; --state-ink: #14532d; --state-dot: #10b981; }
    .ed-detail [data-state='pendiente'] { --state-bg: #ffedd5; --state-ink: #7c2d12; --state-dot: #f97316; }
    .ed-detail [data-state='reprogramado'] { --state-bg: #fef3c7; --state-ink: #713f12; --state-dot: #eab308; }
    .ed-detail [data-state='cancelado'] { --state-bg: #fee2e2; --state-ink: #7f1d1d; --state-dot: #ef4444; }

    .ed-plazo {
        padding: .2rem .6rem;
        border: 1px solid #ffffff40;
        border-radius: 999px;
        color: #fff;
        font-size: .78rem;
        font-weight: 600;
    }

    .ed-mast-meta > .ed-plazo > i { color: inherit; }
    .ed-plazo[data-plazo='vencida'] { border-color: #dc2626; background: #b91c1c; }
    .ed-plazo[data-plazo='hoy'] { border-color: var(--ed-gold); background: var(--ed-gold); color: #192638; }

    .ed-mast-actions { display: flex; flex-wrap: wrap; gap: .6rem; }

    .ed-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .5rem;
        min-height: 2.6rem;
        padding: .55rem .95rem;
        border: 1px solid transparent;
        border-radius: 5px;
        font-size: .86rem;
        font-weight: 700;
        white-space: nowrap;
        cursor: pointer;
    }

    .ed-btn-gold { background: var(--ed-gold); color: #192638; }
    .ed-btn-gold:hover { background: #f5d797; }
    .ed-btn-light { border-color: #ffffff45; background: #ffffff12; color: #fff; }
    .ed-btn-light:hover { background: #ffffff24; }
    .ed-mast :focus-visible { outline-color: #fff; }

    .ed-mast-nav {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        padding-inline: clamp(.45rem, 2.5cqi, 1.75rem);
        border-top: 1px solid #ffffff24;
        background: #0c2238e8;
    }

    .ed-mast-nav a,
    .ed-mast-nav .is-off {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        min-height: 2.8rem;
        padding: .3rem .75rem;
        color: #cee0ee;
        font-size: .82rem;
        font-weight: 600;
    }

    .ed-mast-nav a:hover { background: #ffffff0e; color: #fff; }
    .ed-mast-nav .is-off { opacity: .35; }
    .ed-pager { display: flex; gap: .2rem; }
    .ed-pager small { color: #8fa5ba; font-size: .76rem; font-weight: 500; }

    @container (max-width: 36rem) {
        .ed-pager small { display: none; }
        .ed-mast-actions { width: 100%; }
        .ed-mast-actions > * { flex: 1 1 auto; }
        .ed-mast-actions .ed-btn { width: 100%; }
        .ed-thumbs button { width: 3.9rem; height: 3.9rem; }
    }

    /* ---------- Avisos ---------- */
    .ed-flash { margin-top: 1rem; }

    .ed-aviso {
        display: flex;
        align-items: flex-start;
        gap: .6rem;
        margin-top: 1rem;
        padding: .75rem 1rem;
        border-left: 3px solid #c2410c;
        border-radius: 4px;
        background: #fdf1e4;
        color: #7c2d12;
        font-size: .86rem;
        line-height: 1.45;
    }

    .ed-aviso i { margin-top: .15rem; }

    /* ---------- Cuerpo ---------- */
    .ed-body {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        align-items: start;
        gap: 1rem;
        margin-top: 1rem;
    }

    @container (min-width: 58rem) {
        .ed-body { grid-template-columns: minmax(0, 1.7fr) minmax(17.5rem, 1fr); }
    }

    .ed-main,
    .ed-aside { display: grid; gap: 1rem; min-width: 0; }

    .ed-card {
        min-width: 0;
        padding: 1.1rem clamp(.9rem, 2.4cqi, 1.5rem) 1.25rem;
        border: 1px solid var(--ed-line);
        border-radius: 8px;
        background: #fff;
    }

    .ed-card-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .5rem 1rem;
        margin-bottom: .9rem;
    }

    .ed-card h2 {
        display: flex;
        align-items: center;
        gap: .55rem;
        margin: 0;
        color: var(--ed-ink);
        font: 400 1.25rem/1.2 Georgia, serif;
    }

    .ed-card h2 i { color: #b08a3a; font-size: .9rem; }
    .ed-card-sub { color: var(--ed-muted); font-size: .78rem; }

    /* ---------- Arte ---------- */
    .ed-cover {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        min-height: 14rem;
        max-height: 30rem;
        padding: 0;
        overflow: hidden;
        border: 0;
        border-radius: 6px;
        background-color: #eef1f3;
        background-image: linear-gradient(45deg, #e4e8eb 25%, transparent 25%, transparent 75%, #e4e8eb 75%),
            linear-gradient(45deg, #e4e8eb 25%, transparent 25%, transparent 75%, #e4e8eb 75%);
        background-position: 0 0, 10px 10px;
        background-size: 20px 20px;
        cursor: zoom-in;
    }

    .ed-cover img { display: block; max-width: 100%; max-height: 30rem; object-fit: contain; }

    .ed-cover-zoom {
        position: absolute;
        right: .6rem;
        bottom: .6rem;
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        padding: .35rem .6rem;
        border-radius: 4px;
        background: #10263cd9;
        color: #fff;
        font-size: .75rem;
        font-weight: 600;
        opacity: 0;
        transition: opacity .15s;
    }

    .ed-cover:hover .ed-cover-zoom,
    .ed-cover:focus-visible .ed-cover-zoom { opacity: 1; }

    @media (hover: none) { .ed-cover-zoom { opacity: 1; } }

    .ed-cover-caption {
        display: flex;
        justify-content: space-between;
        gap: .75rem;
        margin-top: .5rem;
        color: var(--ed-muted);
        font-size: .78rem;
    }

    .ed-cover-caption span:first-child { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .ed-thumbs {
        display: flex;
        gap: .5rem;
        margin: .75rem 0 0;
        padding: 2px 2px .3rem;
        overflow-x: auto;
        list-style: none;
    }

    .ed-thumbs button {
        position: relative;
        display: block;
        width: 4.5rem;
        height: 4.5rem;
        padding: 0;
        overflow: hidden;
        border: 1px solid var(--ed-line);
        border-radius: 5px;
        background: #eef1f3;
        cursor: pointer;
    }

    .ed-thumbs button:hover { outline: 2px solid var(--ed-gold); outline-offset: 1px; }
    .ed-thumbs img { width: 100%; height: 100%; object-fit: cover; }

    .ed-thumb-n {
        position: absolute;
        top: .25rem;
        left: .25rem;
        min-width: 1.15rem;
        padding: 0 .25rem;
        border-radius: 3px;
        background: #10263cd9;
        color: #fff;
        font-size: .68rem;
        font-weight: 700;
        line-height: 1.15rem;
        text-align: center;
    }

    .ed-img-error {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
        min-height: inherit;
        padding: .5rem;
        color: #b91c1c;
        font-size: .75rem;
        text-align: center;
    }

    .ed-empty {
        padding: 1.5rem 1rem;
        border: 1px dashed #cfd6dc;
        border-radius: 6px;
        color: var(--ed-muted);
        font-size: .86rem;
        text-align: center;
    }

    .ed-empty a { color: #1c57a4; font-weight: 600; }
    .ed-empty a:hover { text-decoration: underline; }

    /* ---------- Texto ---------- */
    .ed-copy {
        padding: 1rem 1.1rem;
        border: 1px solid var(--ed-line);
        border-radius: 6px;
        background: var(--ed-paper);
        color: #1f2f3f;
        font-size: .95rem;
        line-height: 1.6;
        white-space: pre-line;
        overflow-wrap: anywhere;
    }

    .ed-btn-ghost {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        min-height: 2.2rem;
        padding: .35rem .7rem;
        border: 1px solid var(--ed-line);
        border-radius: 5px;
        background: #fff;
        color: var(--ed-ink);
        font-size: .8rem;
        font-weight: 600;
        cursor: pointer;
    }

    .ed-btn-ghost:hover { border-color: #c9d1d8; background: var(--ed-paper); }
    .ed-btn-ghost.is-ok { border-color: #10b981; background: #ecfdf5; color: #047857; }

    .ed-tags { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; margin-top: .85rem; }

    .ed-label {
        margin-right: .25rem;
        color: var(--ed-muted);
        font-size: .7rem;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
    }

    .ed-tag { padding: .2rem .55rem; border-radius: 4px; background: #f3eefc; color: #5b3a8c; font-size: .8rem; }

    /* ---------- Otros archivos ---------- */
    .ed-files { display: grid; gap: .5rem; margin: 0; padding: 0; list-style: none; }

    .ed-file {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: .6rem .75rem;
        border: 1px solid var(--ed-line);
        border-radius: 6px;
    }

    .ed-file-icon {
        display: grid;
        flex-shrink: 0;
        place-items: center;
        width: 2.25rem;
        height: 2.25rem;
        border-radius: 5px;
        background: var(--ed-paper);
        color: #a82429;
    }

    .ed-file button,
    .ed-file .ed-file-name {
        flex: 1;
        min-width: 0;
        padding: 0;
        border: 0;
        background: none;
        color: inherit;
        text-align: left;
        cursor: pointer;
    }

    .ed-file strong { display: block; overflow: hidden; font-size: .88rem; text-overflow: ellipsis; white-space: nowrap; }
    .ed-file small { color: var(--ed-muted); font-size: .75rem; }
    .ed-file > a { flex-shrink: 0; color: #1c57a4; font-size: .8rem; font-weight: 600; }
    .ed-file > a:hover { text-decoration: underline; }

    /* ---------- Ficha ---------- */
    .ed-ficha { display: grid; margin: 0; }

    .ed-ficha > div {
        display: grid;
        grid-template-columns: 6.5rem minmax(0, 1fr);
        gap: .75rem;
        padding: .6rem 0;
        border-top: 1px solid #eef1f3;
    }

    .ed-ficha > div:first-child { padding-top: 0; border-top: 0; }

    .ed-ficha dt {
        padding-top: .15rem;
        color: var(--ed-muted);
        font-size: .7rem;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
    }

    .ed-ficha dd { min-width: 0; margin: 0; font-size: .88rem; overflow-wrap: anywhere; }
    .ed-vacio { color: #8a97a3; }

    .ed-chips { display: flex; flex-wrap: wrap; gap: .35rem; }

    .ed-chip {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        padding: .2rem .5rem;
        border: 1px solid var(--ed-line);
        border-radius: 4px;
        background: #fff;
        font-size: .78rem;
        font-weight: 600;
    }

    .ed-chip > i { color: var(--ed-muted); }
    .ed-chip .red-logo { font-size: .95rem; }

    .ed-link { display: inline-flex; align-items: center; gap: .4rem; max-width: 100%; color: #1c57a4; font-weight: 600; }
    .ed-link:hover { text-decoration: underline; }
    .ed-link span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    /* ---------- Notas ---------- */
    .ed-nota + .ed-nota { margin-top: .9rem; }

    .ed-nota p {
        margin: .4rem 0 0;
        padding: .7rem .85rem;
        border-radius: 6px;
        background: var(--ed-paper);
        font-size: .88rem;
        line-height: 1.55;
        white-space: pre-line;
        overflow-wrap: anywhere;
    }

    .ed-nota-admin p { border-left: 3px solid #7c5cc4; background: #f5f0fb; }

    /* ---------- Seguimiento ---------- */
    .ed-timeline { margin: 0; padding: 0; list-style: none; }
    .ed-timeline li { position: relative; padding: 0 0 .95rem 1.4rem; font-size: .86rem; }

    .ed-timeline li::before {
        position: absolute;
        top: .35rem;
        left: .2rem;
        width: .55rem;
        height: .55rem;
        border-radius: 50%;
        background: #9fb0c0;
        content: '';
    }

    .ed-timeline li::after {
        position: absolute;
        top: 1rem;
        bottom: .1rem;
        left: .45rem;
        width: 1px;
        background: var(--ed-line);
        content: '';
    }

    .ed-timeline li:last-child { padding-bottom: 0; }
    .ed-timeline li:last-child::after { display: none; }
    .ed-timeline li[data-tipo='publicado']::before { background: #10b981; }
    .ed-timeline time { display: block; color: var(--ed-muted); font-size: .76rem; }
</style>

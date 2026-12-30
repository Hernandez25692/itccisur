<style>
    .vt { color: #1e293b; font-size: 14px; }
    .vt h1 { font-size: 1.5rem; font-weight: 700; color: #0C1C3C; margin: 0; }
    .vt .sub { color: #64748b; margin: 2px 0 0; }
    .vt .barra { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; justify-content: space-between; margin-bottom: 18px; }
    .vt .acciones { display: flex; flex-wrap: wrap; gap: 8px; align-items: flex-end; }
    .vt label { font-size: 12px; font-weight: 600; color: #475569; display: block; margin-bottom: 3px; }
    .vt input:not([type=checkbox]), .vt select { border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px 8px; font-size: 14px; background: #fff; color: #0f172a; }
    .vt select { padding-right: 28px; }
    .vt input:focus, .vt select:focus { outline: 2px solid #C5A049; outline-offset: -1px; border-color: #C5A049; }
    .vt .btn { display: inline-flex; align-items: center; gap: 7px; border: 1px solid #cbd5e1; background: #fff; color: #0C1C3C; border-radius: 6px; padding: 7px 13px; font-weight: 600; font-size: 14px; text-decoration: none; cursor: pointer; }
    .vt .btn:hover { background: #f1f5f9; }
    .vt .btn:disabled { opacity: .5; cursor: default; }
    .vt .btn.principal { background: #0C1C3C; border-color: #0C1C3C; color: #fff; }
    .vt .btn.principal:hover { background: #1A2A4F; }
    .vt .codigos { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-bottom: 18px; }
    .vt .codigo { border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px 12px; background: linear-gradient(#F7FAFD, #E4EEF8); }
    .vt .codigo b { font-size: 20px; color: #0C1C3C; }
    .vt .codigo p { margin: 2px 0 8px; color: #475569; font-variant-numeric: tabular-nums; }
    .vt .tabla { overflow-x: auto; border: 1px solid #cbd5e1; border-radius: 8px; }
    .vt table { width: 100%; border-collapse: collapse; margin: 0; font-size: 14px; }
    .vt th { background: #2e75b6; color: #fff; font-weight: 600; padding: 8px; text-align: left; white-space: nowrap; }
    .vt td { padding: 6px 8px; border-top: 1px solid #e2e8f0; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .vt .num { text-align: right; }
    .vt tfoot td { font-weight: 700; background: #f1f5f9; }
    /* La tabla se desplaza sola: los códigos y el total quedan siempre a la vista */
    .vt .captura { max-height: max(340px, calc(100vh - 430px)); overflow: auto; }
    .vt .captura thead th { position: sticky; top: 0; z-index: 1; }
    .vt .captura tfoot td { position: sticky; bottom: 0; }
    .vt .captura tbody tr:not(.editando):hover { background: #f8fafc; }
    .vt .captura .editando td { padding: 5px 4px; background: #fffaf0; }
    .vt .captura input, .vt .captura select { width: 100%; min-width: 105px; scroll-margin: 60px; }
    .vt .captura .mal { border-color: #dc2626; background: #fef2f2; }
    .vt .botones { text-align: right; }
    .vt .icono { border: 0; background: none; color: #1d4ed8; cursor: pointer; padding: 6px 9px; border-radius: 6px; }
    .vt .icono:hover { background: #e2e8f0; }
    .vt .icono.rojo { color: #b91c1c; }
    .vt .icono.verde { color: #15803d; }
    .vt .aviso { border-radius: 6px; padding: 10px 14px; margin-bottom: 14px; border: 1px solid; }
    .vt .aviso.ok { background: #f0fdf4; border-color: #86efac; color: #166534; }
    .vt .aviso.error { background: #fef2f2; border-color: #fca5a5; color: #991b1b; }
    .vt .aviso.ojo { background: #fffbeb; border-color: #fcd34d; color: #92400e; }
    .vt .aviso ul { margin: 0; padding-left: 18px; }
    .vt h2 { font-size: 1.05rem; font-weight: 700; color: #0C1C3C; margin: 22px 0 8px; }
    .vt .enlace { border: 0; background: none; color: #1d4ed8; font-weight: 600; cursor: pointer; padding: 0; font-size: inherit; }
    .vt .enlace:hover { text-decoration: underline; }
    .vt .campo { margin-bottom: 16px; max-width: 460px; }
    .vt .campo input:not([type=checkbox]), .vt .campo select { width: 100%; }
    .vt .campo small { color: #64748b; }
</style>

<style>
    @page { margin: 95px 32px 50px 32px; }
    * { font-family: "DejaVu Sans", sans-serif; }
    body { font-size: 9.5px; color: #2a235a; }
    header { position: fixed; top: -78px; left: 0; right: 0; height: 62px; }
    footer { position: fixed; bottom: -32px; left: 0; right: 0; height: 20px; font-size: 8px; color: #8a86a8; }
    .barra { height: 5px; background: #e83fb0; border-bottom: 3px solid #a12bf0; }
    .cab td { vertical-align: middle; }
    .logo { width: 38px; height: 38px; border-radius: 19px; background: #a12bf0; color: #fff;
            text-align: center; font-weight: bold; font-size: 15px; line-height: 38px; }
    .empresa { font-size: 13px; font-weight: bold; color: #2a235a; }
    .sub { color: #8a86a8; font-size: 8.5px; }
    .titulo { font-size: 15px; font-weight: bold; color: #a12bf0; margin: 0 0 4px; }
    .filtros { margin-bottom: 10px; }
    .chip { display: inline-block; background: #fbe6f6; color: #7a2a8f; border-radius: 8px;
            padding: 2px 7px; margin: 0 4px 3px 0; font-size: 8px; }
    table.datos { width: 100%; border-collapse: collapse; }
    table.datos th { background: #2a235a; color: #fff; padding: 6px 5px; font-size: 8.5px; text-align: left; }
    table.datos td { padding: 5px; border-bottom: 1px solid #efe3f6; }
    table.datos tr:nth-child(even) td { background: #fdf3fb; }
    table.datos tr.totales td { background: #e83fb0; color: #fff; font-weight: bold; border: 0; }
    .num { text-align: right !important; white-space: nowrap; }
    .pagina:after { content: "Página " counter(page) " de " counter(pages); }
    .vacio { text-align: center; color: #8a86a8; padding: 20px; }
</style>

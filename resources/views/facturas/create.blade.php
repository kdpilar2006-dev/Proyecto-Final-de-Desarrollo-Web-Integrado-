@extends('layouts.app')
@section('titulo', 'Realizar venta')

@php
    $catalogoArticulos = $articulos->map(fn ($a) => [
        'id' => $a->id_articulo,
        'descripcion' => $a->descripcion,
        'precio' => $a->precio_venta,
        'stock' => $a->stock,
    ])->values();
    $catalogoClientes = $clientes->mapWithKeys(fn ($c) => [
        $c->Documento => $c->nombre_completo.' · '.($c->Direccion ?? ''),
    ]);
    $itemsAnteriores = array_values(old('items') ?? []);
@endphp

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Realizar venta (facturar)', 'icono' => 'cart-plus'])

<form action="{{ route('facturas.store') }}" method="POST" id="form-factura">
    @csrf
    <div class="row g-3">
        <div class="col-xl-8">
            {{-- Datos de cabecera --}}
            <div class="card mb-3">
                <div class="card-header bg-white"><strong>Datos de la factura</strong></div>
                <div class="card-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Cliente *</label>
                        <input type="text" name="cod_cliente" id="cod_cliente" list="lista-clientes" autocomplete="off"
                               value="{{ old('cod_cliente', $clienteSeleccionado) }}"
                               class="form-control @error('cod_cliente') is-invalid @enderror"
                               placeholder="Escriba documento o nombre..." required>
                        <datalist id="lista-clientes">
                            @foreach ($clientes as $c)
                                <option value="{{ $c->Documento }}">{{ $c->nombre_completo }}</option>
                            @endforeach
                        </datalist>
                        <div class="form-text" id="nombre-cliente">&nbsp;</div>
                        @error('cod_cliente')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6 d-flex align-items-start pt-md-4">
                        <a href="{{ route('clientes.create') }}" target="_blank" class="btn btn-outline-secondary mt-md-1">
                            <i class="bi bi-person-plus"></i> Cliente nuevo
                        </a>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Empleado *</label>
                        <input type="text" name="Nombre_empleado" maxlength="30" value="{{ old('Nombre_empleado') }}" class="form-control @error('Nombre_empleado') is-invalid @enderror" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Fecha *</label>
                        <input type="date" name="Fecha_facturacion" value="{{ old('Fecha_facturacion', $hoy) }}" class="form-control @error('Fecha_facturacion') is-invalid @enderror" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Forma de pago *</label>
                        <select name="cod_formapago" class="form-select @error('cod_formapago') is-invalid @enderror" required>
                            @foreach ($formasPago as $fp)
                                <option value="{{ $fp->id_formapago }}" @selected(old('cod_formapago') == $fp->id_formapago)>{{ $fp->Descripcion_formapago }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Agregar artículos --}}
            <div class="card">
                <div class="card-header bg-white"><strong>Artículos</strong></div>
                <div class="card-body">
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-7">
                            <label class="form-label small text-muted">Artículo</label>
                            <select id="sel-articulo" class="form-select">
                                <option value="">Seleccione un artículo...</option>
                                @foreach ($articulos as $a)
                                    <option value="{{ $a->id_articulo }}">{{ $a->id_articulo }} — {{ $a->descripcion }} (stock {{ $a->stock }}) · @soles($a->precio_venta)</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small text-muted">Cantidad</label>
                            <input type="number" id="cant-articulo" class="form-control" min="1" value="1">
                        </div>
                        <div class="col-md-3">
                            <button type="button" id="btn-agregar" class="btn btn-success w-100"><i class="bi bi-plus-lg"></i> Agregar</button>
                        </div>
                    </div>
                    <div id="aviso" class="alert alert-warning py-2 d-none"></div>

                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                            <tr><th>Cód.</th><th>Descripción</th><th class="text-end">P. unit.</th><th style="width:130px">Cantidad</th><th class="text-end">Importe</th><th></th></tr>
                            </thead>
                            <tbody id="detalle">
                            <tr id="fila-vacia"><td colspan="6" class="text-center text-muted py-4">Aún no se agregaron artículos.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Totales --}}
        <div class="col-xl-4">
            <div class="card position-sticky" style="top: 1rem">
                <div class="card-header bg-white"><strong>Resumen</strong></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><span id="t-subtotal">—</span></div>
                    <div class="d-flex justify-content-between mb-2"><span>IGV ({{ config('facturacion.igv') * 100 }}%)</span><span id="t-igv">—</span></div>
                    <hr>
                    <div class="d-flex justify-content-between fs-4 fw-bold"><span>Total</span><span id="t-total">—</span></div>
                    <button class="btn btn-primary btn-lg w-100 mt-4" id="btn-guardar" disabled>
                        <i class="bi bi-receipt"></i> Generar factura
                    </button>
                    <small class="text-muted d-block mt-2">Al guardar se descontará el stock de cada artículo.</small>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const ARTICULOS = @json($catalogoArticulos);
    const CLIENTES = @json($catalogoClientes);
    const IGV = {{ (float) config('facturacion.igv') }};
    const MONEDA = @json(config('facturacion.moneda'));
    const ANTERIORES = @json($itemsAnteriores);

    const porId = Object.fromEntries(ARTICULOS.map(a => [String(a.id), a]));
    const items = new Map(); // id -> cantidad

    const $ = id => document.getElementById(id);
    const dinero = n => MONEDA + ' ' + Number(n).toLocaleString('es-PE', { maximumFractionDigits: 0 });

    function aviso(texto) {
        const el = $('aviso');
        el.textContent = texto;
        el.classList.toggle('d-none', !texto);
    }

    function mostrarCliente() {
        const doc = $('cod_cliente').value.trim();
        $('nombre-cliente').innerHTML = CLIENTES[doc]
            ? '<i class="bi bi-person-check text-success"></i> ' + CLIENTES[doc]
            : (doc ? '<span class="text-danger">Cliente no registrado</span>' : '&nbsp;');
    }

    function agregar(id, cantidad) {
        const art = porId[String(id)];
        if (!art) return aviso('Seleccione un artículo válido.');
        cantidad = parseInt(cantidad, 10);
        if (!cantidad || cantidad < 1) return aviso('La cantidad debe ser mayor a 0.');
        const nueva = (items.get(art.id) || 0) + cantidad;
        if (nueva > art.stock) return aviso(`Stock insuficiente para "${art.descripcion}". Disponible: ${art.stock}.`);
        items.set(art.id, nueva);
        aviso('');
        pintar();
    }

    function pintar() {
        const tbody = $('detalle');
        tbody.innerHTML = '';
        let subtotal = 0, i = 0;

        if (items.size === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Aún no se agregaron artículos.</td></tr>';
        }

        items.forEach((cantidad, id) => {
            const art = porId[String(id)];
            const importe = art.precio * cantidad;
            subtotal += importe;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${art.id}
                    <input type="hidden" name="items[${i}][id_articulo]" value="${art.id}">
                </td>
                <td>${art.descripcion.replace(/</g, '&lt;')}<br><small class="text-muted">Stock: ${art.stock}</small></td>
                <td class="text-end">${dinero(art.precio)}</td>
                <td><input type="number" class="form-control form-control-sm cant" name="items[${i}][cantidad]"
                           min="1" max="${art.stock}" value="${cantidad}" data-id="${art.id}"></td>
                <td class="text-end">${dinero(importe)}</td>
                <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger quitar" data-id="${art.id}"><i class="bi bi-x-lg"></i></button></td>`;
            tbody.appendChild(tr);
            i++;
        });

        const igv = Math.round(subtotal * IGV);
        $('t-subtotal').textContent = dinero(subtotal);
        $('t-igv').textContent = dinero(igv);
        $('t-total').textContent = dinero(subtotal + igv);
        $('btn-guardar').disabled = items.size === 0;
    }

    $('btn-agregar').addEventListener('click', () => {
        agregar($('sel-articulo').value, $('cant-articulo').value);
        $('cant-articulo').value = 1;
        $('sel-articulo').focus();
    });

    $('detalle').addEventListener('change', e => {
        if (!e.target.classList.contains('cant')) return;
        const id = parseInt(e.target.dataset.id, 10);
        const art = porId[String(id)];
        let cant = parseInt(e.target.value, 10) || 1;
        if (cant > art.stock) { aviso(`Stock insuficiente para "${art.descripcion}". Disponible: ${art.stock}.`); cant = art.stock; }
        else aviso('');
        items.set(id, Math.max(1, cant));
        pintar();
    });

    $('detalle').addEventListener('click', e => {
        const btn = e.target.closest('.quitar');
        if (!btn) return;
        items.delete(parseInt(btn.dataset.id, 10));
        pintar();
    });

    $('cod_cliente').addEventListener('input', mostrarCliente);

    $('form-factura').addEventListener('submit', e => {
        if (items.size === 0) { e.preventDefault(); aviso('Agregue al menos un artículo.'); }
        else if (!CLIENTES[$('cod_cliente').value.trim()]) { e.preventDefault(); aviso('Seleccione un cliente registrado.'); }
    });

    // Restaurar artículos si el formulario volvió con errores
    ANTERIORES.forEach(it => {
        const art = porId[String(it.id_articulo)];
        if (art) items.set(art.id, Math.min(parseInt(it.cantidad, 10) || 1, art.stock));
    });

    mostrarCliente();
    pintar();
})();
</script>
@endpush

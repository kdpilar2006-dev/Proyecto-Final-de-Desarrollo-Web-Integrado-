@extends('layouts.app')
@section('titulo', 'Actualizar stock')

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Actualizar stock (inventario)', 'icono' => 'arrow-down-up'])

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body pb-0">
                <form method="GET" class="input-group mb-3">
                    <input type="text" name="buscar" value="{{ request('buscar') }}" class="form-control" placeholder="Buscar artículo por código o descripción">
                    <button class="btn btn-primary"><i class="bi bi-search"></i></button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover fs-tabla-animada align-middle mb-0">
                    <thead><tr><th>Cód.</th><th>Descripción</th><th>Proveedor</th><th class="text-center">Stock</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($articulos as $a)
                        <tr @class(['table-primary' => $seleccionado && $seleccionado->id_articulo == $a->id_articulo])>
                            <td>{{ $a->id_articulo }}</td>
                            <td>{{ $a->descripcion }}</td>
                            <td>{{ $a->proveedor?->Nombre_comercial }}</td>
                            <td class="text-center">
                                <span class="badge {{ $a->stock == 0 ? 'bg-danger' : ($a->stock_bajo ? 'bg-warning text-dark' : 'bg-success') }}">{{ $a->stock }}</span>
                            </td>
                            <td class="text-end">
                                <a href="{{ request()->fullUrlWithQuery(['articulo' => $a->id_articulo]) }}" class="btn btn-sm btn-outline-primary">Seleccionar</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No se encontraron artículos.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($articulos->hasPages())<div class="card-footer bg-white">{{ $articulos->links() }}</div>@endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card position-sticky" style="top: 1rem">
            <div class="card-header bg-white"><strong>Movimiento de inventario</strong></div>
            <div class="card-body">
                @if ($seleccionado)
                    <h5 class="mb-1">{{ $seleccionado->descripcion }}</h5>
                    <p class="text-muted mb-3">
                        Código {{ $seleccionado->id_articulo }} · Stock actual:
                        <strong class="fs-5">{{ $seleccionado->stock }}</strong> und. ·
                        Último ingreso: {{ $seleccionado->fecha_ingreso }}
                    </p>
                    <form action="{{ route('articulos.stock.update', $seleccionado) }}" method="POST">
                        @csrf @method('PUT')
                        <div class="mb-3">
                            <label class="form-label">Operación</label>
                            @php $op = old('operacion', 'ingreso'); @endphp
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="operacion" id="op-ingreso" value="ingreso" @checked($op === 'ingreso')>
                                <label class="btn btn-outline-success" for="op-ingreso"><i class="bi bi-plus-circle"></i> Ingreso</label>
                                <input type="radio" class="btn-check" name="operacion" id="op-salida" value="salida" @checked($op === 'salida')>
                                <label class="btn btn-outline-danger" for="op-salida"><i class="bi bi-dash-circle"></i> Salida</label>
                                <input type="radio" class="btn-check" name="operacion" id="op-ajuste" value="ajuste" @checked($op === 'ajuste')>
                                <label class="btn btn-outline-secondary" for="op-ajuste"><i class="bi bi-sliders"></i> Ajuste</label>
                            </div>
                            <div class="form-text" id="ayuda-operacion"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" id="label-cantidad">Cantidad</label>
                            <input type="number" name="cantidad" min="0" step="1" value="{{ old('cantidad') }}" class="form-control form-control-lg @error('cantidad') is-invalid @enderror" required>
                            @error('cantidad')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3" id="grupo-costo">
                            <label class="form-label">Nuevo precio de costo (opcional)</label>
                            <input type="number" name="precio_costo" min="0" step="1" value="{{ old('precio_costo') }}" class="form-control" placeholder="Actual: {{ $seleccionado->precio_costo }}">
                        </div>
                        <button class="btn btn-primary w-100"><i class="bi bi-check-lg"></i> Registrar movimiento</button>
                    </form>
                @else
                    <p class="text-muted mb-0"><i class="bi bi-hand-index"></i> Seleccione un artículo de la lista para registrar un ingreso, una salida o un ajuste de stock.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const ayudas = {
            ingreso: ['Cantidad a ingresar', 'Suma unidades al stock (compra o entrada de mercadería) y actualiza la fecha de ingreso.'],
            salida: ['Cantidad a retirar', 'Resta unidades del stock (merma, pérdida o consumo interno).'],
            ajuste: ['Stock contado físicamente', 'Reemplaza el stock por la cantidad contada en el almacén.'],
        };
        const radios = document.querySelectorAll('input[name="operacion"]');
        function actualizar() {
            const op = document.querySelector('input[name="operacion"]:checked')?.value || 'ingreso';
            document.getElementById('label-cantidad').textContent = ayudas[op][0];
            document.getElementById('ayuda-operacion').textContent = ayudas[op][1];
            document.getElementById('grupo-costo').style.display = op === 'ingreso' ? '' : 'none';
        }
        radios.forEach(r => r.addEventListener('change', actualizar));
        if (radios.length) actualizar();
    })();
</script>
@endpush

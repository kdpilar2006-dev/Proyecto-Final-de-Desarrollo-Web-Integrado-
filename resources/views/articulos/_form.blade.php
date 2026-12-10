@php $nuevo = ! $articulo->exists; @endphp
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Descripción *</label>
        <input type="text" name="descripcion" maxlength="30" value="{{ old('descripcion', $articulo->descripcion) }}" class="form-control @error('descripcion') is-invalid @enderror" required>
        @error('descripcion')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Tipo de artículo *</label>
        <select name="cod_tipo_articulo" class="form-select @error('cod_tipo_articulo') is-invalid @enderror" required>
            <option value="">Seleccione...</option>
            @foreach ($tipos as $t)
                <option value="{{ $t->id_tipoarticulo }}" @selected(old('cod_tipo_articulo', $articulo->cod_tipo_articulo) == $t->id_tipoarticulo)>{{ $t->descripcion_articulo }}</option>
            @endforeach
        </select>
        @error('cod_tipo_articulo')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Proveedor *</label>
        <select name="cod_proveedor" class="form-select @error('cod_proveedor') is-invalid @enderror" required>
            <option value="">Seleccione...</option>
            @foreach ($proveedores as $p)
                <option value="{{ $p->No_documento }}" @selected(old('cod_proveedor', $articulo->cod_proveedor ?? request('proveedor')) == $p->No_documento)>{{ $p->Nombre_comercial }}</option>
            @endforeach
        </select>
        @error('cod_proveedor')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Precio de costo ({{ config('facturacion.moneda') }}) *</label>
        <input type="number" name="precio_costo" min="0" step="1" value="{{ old('precio_costo', $articulo->precio_costo) }}" class="form-control @error('precio_costo') is-invalid @enderror" required>
        @error('precio_costo')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Precio de venta ({{ config('facturacion.moneda') }}) *</label>
        <input type="number" name="precio_venta" min="0" step="1" value="{{ old('precio_venta', $articulo->precio_venta) }}" class="form-control @error('precio_venta') is-invalid @enderror" required>
        @error('precio_venta')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Precio sin IGV; el impuesto se calcula al facturar.</div>
    </div>
    <div class="col-md-3">
        <label class="form-label">{{ $nuevo ? 'Stock inicial *' : 'Stock actual' }}</label>
        @if ($nuevo)
            <input type="number" name="stock" min="0" step="1" value="{{ old('stock', $articulo->stock ?? 0) }}" class="form-control @error('stock') is-invalid @enderror" required>
            @error('stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @else
            <div class="input-group">
                <input type="text" class="form-control" value="{{ $articulo->stock }}" disabled>
                <a href="{{ route('articulos.stock', ['articulo' => $articulo->id_articulo]) }}" class="btn btn-outline-success">Actualizar</a>
            </div>
        @endif
    </div>
    @unless ($nuevo)
        <div class="col-md-3">
            <label class="form-label">Fecha de último ingreso</label>
            <input type="text" class="form-control" value="{{ $articulo->fecha_ingreso }}" disabled>
        </div>
    @endunless
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
    <a href="{{ route('articulos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>

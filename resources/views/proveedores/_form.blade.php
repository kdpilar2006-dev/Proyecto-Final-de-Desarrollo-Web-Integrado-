@php $editando = $proveedor->exists; @endphp
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Tipo de documento *</label>
        <select name="cod_tipo_documento" class="form-select @error('cod_tipo_documento') is-invalid @enderror" required>
            <option value="">Seleccione...</option>
            @foreach ($tiposDocumento as $t)
                <option value="{{ $t->id_tipo_documento }}" @selected(old('cod_tipo_documento', $proveedor->cod_tipo_documento ?? 2) == $t->id_tipo_documento)>{{ $t->Descripcion }}</option>
            @endforeach
        </select>
        @error('cod_tipo_documento')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Número de documento *</label>
        <input type="text" name="No_documento" maxlength="20" value="{{ old('No_documento', $proveedor->No_documento) }}"
               class="form-control @error('No_documento') is-invalid @enderror" @readonly($editando) @required(! $editando)>
        @error('No_documento')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Nombre comercial *</label>
        <input type="text" name="Nombre_comercial" maxlength="20" value="{{ old('Nombre_comercial', $proveedor->Nombre_comercial) }}" class="form-control @error('Nombre_comercial') is-invalid @enderror" required>
        @error('Nombre_comercial')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Nombre del contacto *</label>
        <input type="text" name="Nombre" maxlength="20" value="{{ old('Nombre', $proveedor->Nombre) }}" class="form-control @error('Nombre') is-invalid @enderror" required>
        @error('Nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Apellido del contacto *</label>
        <input type="text" name="Apellido" maxlength="20" value="{{ old('Apellido', $proveedor->Apellido) }}" class="form-control @error('Apellido') is-invalid @enderror" required>
        @error('Apellido')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Dirección</label>
        <input type="text" name="direccion" maxlength="20" value="{{ old('direccion', $proveedor->direccion) }}" class="form-control @error('direccion') is-invalid @enderror">
        @error('direccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Ciudad *</label>
        <select name="cod_ciudad" class="form-select @error('cod_ciudad') is-invalid @enderror" required>
            <option value="">Seleccione...</option>
            @foreach ($ciudades as $c)
                <option value="{{ $c->Codigo_ciudad }}" @selected(old('cod_ciudad', $proveedor->cod_ciudad) == $c->Codigo_ciudad)>{{ $c->Nombre_ciudad }}</option>
            @endforeach
        </select>
        @error('cod_ciudad')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Teléfono</label>
        <input type="text" name="Telefono" maxlength="15" value="{{ old('Telefono', $proveedor->Telefono) }}" class="form-control @error('Telefono') is-invalid @enderror">
        @error('Telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
    <a href="{{ route('proveedores.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>

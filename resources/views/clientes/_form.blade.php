@php $editando = $cliente->exists; @endphp
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Tipo de documento *</label>
        <select name="cod_tipo_documento" class="form-select @error('cod_tipo_documento') is-invalid @enderror" required>
            <option value="">Seleccione...</option>
            @foreach ($tiposDocumento as $t)
                <option value="{{ $t->id_tipo_documento }}" @selected(old('cod_tipo_documento', $cliente->cod_tipo_documento) == $t->id_tipo_documento)>{{ $t->Descripcion }}</option>
            @endforeach
        </select>
        @error('cod_tipo_documento')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-8">
        <label class="form-label">Número de documento *</label>
        <input type="text" name="Documento" maxlength="15" value="{{ old('Documento', $cliente->Documento) }}"
               class="form-control @error('Documento') is-invalid @enderror" @readonly($editando) @required(! $editando)>
        @error('Documento')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @if ($editando)<div class="form-text">El documento es la llave del cliente y no se puede modificar.</div>@endif
    </div>
    <div class="col-md-6">
        <label class="form-label">Nombres *</label>
        <input type="text" name="Nombres" maxlength="30" value="{{ old('Nombres', $cliente->Nombres) }}" class="form-control @error('Nombres') is-invalid @enderror" required>
        @error('Nombres')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Apellidos *</label>
        <input type="text" name="Apellidos" maxlength="30" value="{{ old('Apellidos', $cliente->Apellidos) }}" class="form-control @error('Apellidos') is-invalid @enderror" required>
        @error('Apellidos')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Dirección</label>
        <input type="text" name="Direccion" maxlength="20" value="{{ old('Direccion', $cliente->Direccion) }}" class="form-control @error('Direccion') is-invalid @enderror">
        @error('Direccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Ciudad *</label>
        <select name="cod_ciudad" class="form-select @error('cod_ciudad') is-invalid @enderror" required>
            <option value="">Seleccione...</option>
            @foreach ($ciudades as $c)
                <option value="{{ $c->Codigo_ciudad }}" @selected(old('cod_ciudad', $cliente->cod_ciudad) == $c->Codigo_ciudad)>{{ $c->Nombre_ciudad }}</option>
            @endforeach
        </select>
        @error('cod_ciudad')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Teléfono</label>
        <input type="text" name="Telefono" maxlength="20" value="{{ old('Telefono', $cliente->Telefono) }}" class="form-control @error('Telefono') is-invalid @enderror">
        @error('Telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
    <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>

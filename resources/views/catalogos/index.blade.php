@extends('layouts.app')
@section('titulo', 'Catálogos')

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Catálogos del sistema', 'icono' => 'gear'])

<div class="row g-3">
    @foreach ($catalogos as $tabla => $cat)
        <div class="col-md-6 col-xl-3">
            <div class="card h-100">
                <div class="card-header bg-white"><strong>{{ $cat['titulo'] }}</strong></div>
                <div class="card-body pb-0">
                    <form action="{{ route('catalogos.store', $tabla) }}" method="POST" class="input-group input-group-sm mb-3">
                        @csrf
                        <input type="text" name="descripcion" maxlength="{{ $cat['max'] }}" class="form-control" placeholder="Nuevo..." required>
                        <button class="btn btn-primary"><i class="bi bi-plus-lg"></i></button>
                    </form>
                </div>
                <ul class="list-group list-group-flush">
                    @foreach ($cat['items'] as $item)
                        <li class="list-group-item d-flex justify-content-between align-items-center py-1">
                            <span><small class="text-muted">{{ $item->id }}.</small> {{ $item->descripcion }}</span>
                            <form action="{{ route('catalogos.destroy', [$tabla, $item->id]) }}" method="POST" data-confirmar="¿Eliminar «{{ $item->descripcion }}»?">
                                @csrf @method('DELETE')
                                <button class="btn btn-link btn-sm text-danger p-0"><i class="bi bi-trash"></i></button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endforeach
</div>
@endsection

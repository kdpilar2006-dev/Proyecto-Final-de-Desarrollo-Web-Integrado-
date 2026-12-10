@extends('layouts.app')
@section('titulo', 'Editar proveedor')

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Editar proveedor', 'icono' => 'pencil-square'])
<div class="card"><div class="card-body">
    <form action="{{ route('proveedores.update', $proveedor) }}" method="POST">
        @csrf @method('PUT')
        @include('proveedores._form')
    </form>
</div></div>
@endsection

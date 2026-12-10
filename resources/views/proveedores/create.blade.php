@extends('layouts.app')
@section('titulo', 'Registrar proveedor')

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Registrar proveedor', 'icono' => 'truck'])
<div class="card"><div class="card-body">
    <form action="{{ route('proveedores.store') }}" method="POST">
        @csrf
        @include('proveedores._form')
    </form>
</div></div>
@endsection

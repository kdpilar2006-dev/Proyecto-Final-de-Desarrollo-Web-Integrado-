@extends('layouts.app')
@section('titulo', 'Editar cliente')

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Editar cliente', 'icono' => 'pencil-square'])
<div class="card"><div class="card-body">
    <form action="{{ route('clientes.update', $cliente) }}" method="POST">
        @csrf @method('PUT')
        @include('clientes._form')
    </form>
</div></div>
@endsection

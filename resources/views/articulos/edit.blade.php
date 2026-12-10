@extends('layouts.app')
@section('titulo', 'Editar artículo')

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Editar artículo #'.$articulo->id_articulo, 'icono' => 'pencil-square'])
<div class="card"><div class="card-body">
    <form action="{{ route('articulos.update', $articulo) }}" method="POST">
        @csrf @method('PUT')
        @include('articulos._form')
    </form>
</div></div>
@endsection

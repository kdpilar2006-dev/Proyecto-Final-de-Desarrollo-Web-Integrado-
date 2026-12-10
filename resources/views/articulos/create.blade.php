@extends('layouts.app')
@section('titulo', 'Registrar artículo')

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Registrar artículo', 'icono' => 'box-seam'])
<div class="card"><div class="card-body">
    <form action="{{ route('articulos.store') }}" method="POST">
        @csrf
        @include('articulos._form')
    </form>
</div></div>
@endsection

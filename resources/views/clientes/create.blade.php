@extends('layouts.app')
@section('titulo', 'Registrar cliente')

@section('contenido')
@include('partials.encabezado', ['titulo' => 'Registrar cliente', 'icono' => 'person-plus'])
<div class="card"><div class="card-body">
    <form action="{{ route('clientes.store') }}" method="POST">
        @csrf
        @include('clientes._form')
    </form>
</div></div>
@endsection

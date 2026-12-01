@extends('layouts.publico')
@section('title', 'Evento cerrado')
@section('content')
<div class="card" style="text-align:center">
    <h1>Este evento ya terminó</h1>
    <p style="margin-top:10px">{{ $station->event->name }} no está recibiendo registros. ¡Nos vemos en el próximo!</p>
</div>
@endsection

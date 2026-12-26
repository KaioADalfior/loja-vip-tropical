@extends('errors.layout')
@section('code', '404')
@section('title', 'Página não encontrada')
@section('message', 'O endereço pode ter mudado ou o produto não está mais disponível.')
@section('secondary')<a href="{{ url('/produtos') }}" class="ghost">Ver produtos</a>@endsection

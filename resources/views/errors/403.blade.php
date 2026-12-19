@extends('errors.layout')
@section('code', '403')
@section('title', 'Akses ditolak')
@section('message')
@php $m = $exception->getMessage(); @endphp
{{ in_array($m, ['', 'This action is unauthorized.', 'Forbidden']) ? 'Anda tidak memiliki hak akses ke halaman ini. Hubungi Administrator IT bila memerlukan akses.' : $m }}
@endsection

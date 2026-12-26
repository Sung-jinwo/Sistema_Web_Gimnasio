@extends('layouts.app')
@section('page-module', 'reporte-alumnos')
@section('title', 'Reporte de alumnos - SIGG')
@section('page-title', 'Reporte de alumnos')
@section('page-subtitle', 'Vista previa y descarga')
@section('content')
<div class="w-full space-y-3" x-data="{ showReporteModal: {{ $errors->any() ? 'true' : 'false' }} }" @reporte-cargado.window="showReporteModal = false">
    <div class="bg-white rounded-lg shadow-sm p-3 sm:p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <button type="button" @click="showReporteModal = true" class="inline-flex min-h-[44px] items-center px-3 py-2 text-pink-700 rounded-lg border border-pink-200 hover:bg-pink-50 text-sm font-semibold"><i class="fas fa-sliders mr-2" aria-hidden="true"></i>Editar filtros y columnas</button>
            <a href="{{ route('alumnos.index') }}" class="inline-flex min-h-[44px] items-center px-3 py-2 text-gray-600 rounded-lg hover:bg-gray-50 text-sm"><i class="fas fa-arrow-left mr-2" aria-hidden="true"></i>Alumnos</a>
        </div>
    </div>
    @include('alumnos.reporte-tabla')
    @include('alumnos.reporte-filtros')
</div>
@endsection

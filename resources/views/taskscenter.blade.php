@extends('layouts.app')

@section('title', 'Dashboard Eksekutif')
@section('breadcrumb', 'Dashboard')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <p class="text-[11px] font-semibold tracking-widest uppercase text-[#0b6b64]">Integrated Management System</p>
            <h1 class="text-2xl font-bold text-[#0f2422]">Dashboard Eksekutif</h1>
        </div>
        @yield('actions')
    </div>

    <div class="bg-white rounded-xl border border-[#dce8e5] p-6 shadow-xs">
        Tugas Hari Ini
    </div>
@endsection

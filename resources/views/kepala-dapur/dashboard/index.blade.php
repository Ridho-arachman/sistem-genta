@extends('kepala-dapur.layouts.app', ['pageTitle' => 'Dashboard Kepala Dapur'])

@section('page_content')
<x-kepala-dapur::page-heading title="Dashboard Kepala Dapur" subtitle="Monitoring CCTV dapur Anda · {{ now()->translatedFormat('l, d F Y') }}" />

@include('kepala-dapur.dashboard._stats', ['stats' => $stats])
@include('kepala-dapur.dashboard._dapur-list', ['dapurs' => $dapurs])

@endsection

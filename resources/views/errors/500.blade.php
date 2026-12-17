@extends('errors.layout')

@section('code', '500')
@section('title', 'Terjadi Kesalahan di Server')
@section('message', 'Permintaan Anda belum dapat diproses karena kendala teknis internal. Detail teknis sudah dicatat ke berkas log server.')

@section('extra')
@php
    $resolvedRefId = request()->attributes->get('error_ref_id') ?? ($errorRefId ?? null);
@endphp
<x-alert variant="warning" title="Kode Referensi Log">
    @if ($resolvedRefId)
        Sertakan kode referensi
        <code class="font-mono text-xs font-bold bg-yellow-100 px-1.5 py-0.5 rounded">{{ $resolvedRefId }}</code>
        saat melaporkan kendala ini kepada pengelola aplikasi.
    @else
        Silakan periksa catatan kesalahan harian di direktori <code class="font-mono text-xs bg-yellow-100 px-1.5 py-0.5 rounded">storage/logs</code> untuk melihat detail stack trace.
    @endif
</x-alert>
@endsection

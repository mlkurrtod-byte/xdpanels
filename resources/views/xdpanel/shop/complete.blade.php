@extends('xdpanel.site.layout')

@section('title', 'Server siap')

@push('head')
    <link rel="stylesheet" href="/xdpanel/shop.css?v={{ @filemtime(public_path('xdpanel/shop.css')) }}">
@endpush

@section('content')
<section class="xsh-wrap">
    <div class="xsh-card" style="text-align:center">
        <h1 class="xsh-title">Panel berhasil dibuat</h1>
        <p class="xsh-sub">Server <strong>{{ $order->server_name }}</strong> sudah aktif dengan paket {{ $order->plan->name }}.</p>
        <a href="{{ route('index') }}" class="xs-btn xs-btn-primary xs-btn-lg">Mengalihkan ke dashboard…</a>
        <script>setTimeout(function(){ window.location.href = @json(route('index')); }, 2500);</script>
    </div>
</section>
@endsection
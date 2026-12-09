@extends('xdpanel.site.layout')

@section('title', 'Invoice')

@push('head')
    <link rel="stylesheet" href="/xdpanel/shop.css?v={{ @filemtime(public_path('xdpanel/shop.css')) }}">
@endpush

@section('content')
@php
    use Pterodactyl\XDPanel\Shop\Enums\OrderStatus;
    $hasPayment = !empty($order->cekpay_transaction_id);
    $unique = $order->unique_code ?? (($order->expected_amount ?? 0) - $order->amount);
@endphp
<section class="xsh-wrap">
    <div class="xsh-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap">
            <div>
                <h1 class="xsh-title">Invoice</h1>
                <p class="xsh-sub">{{ $order->plan->name }} · {{ $order->uuid }}</p>
            </div>
            <span class="xsh-badge xsh-badge-{{ $order->status === OrderStatus::PENDING_PAYMENT ? 'pending' : 'paid' }}">
                {{ OrderStatus::label($order->status) }}
            </span>
        </div>

        <div class="xsh-row"><span>Harga paket</span><strong>Rp{{ number_format($order->amount, 0, ',', '.') }}</strong></div>
        @if($hasPayment && $unique)
        <div class="xsh-row"><span>Kode unik (verifikasi)</span><strong>+ Rp{{ number_format($unique, 0, ',', '.') }}</strong></div>
        @endif
        @if($hasPayment && $order->expected_amount)
        <div class="xsh-row" style="border:none;padding-top:0.75rem"><span>Total bayar</span><span class="xsh-total">Rp{{ number_format($order->expected_amount, 0, ',', '.') }}</span></div>
        @endif

        @if ($errors->has('pay'))
            <div class="xs-alert xs-alert-danger" style="margin:1rem 0">{{ $errors->first('pay') }}</div>
        @endif

        @if (!$hasPayment)
            <h2 style="font-size:1rem;margin:1.25rem 0 0.5rem">Pilih pembayaran</h2>
            @if (empty($methods))
                <p class="xsh-hint bad">Metode pembayaran belum tersedia. Silakan hubungi admin panel.</p>
            @else
                <form method="POST" action="{{ route('xd.shop.invoice.pay', $order) }}">
                    @csrf
                    <div class="xsh-methods">
                        @foreach ($methods as $m)
                            @php
                                $mid = $m['id'] ?? $m['payment_method_id'] ?? '';
                                $label = $m['label'] ?? $m['display_name'] ?? $m['name'] ?? $m['provider'] ?? $mid;
                            @endphp
                            @if ($mid)
                            <label class="xsh-method">
                                <input type="radio" name="payment_method_id" value="{{ $mid }}" required>
                                <input type="hidden" name="payment_method_label" value="{{ $label }}" disabled class="xd-pm-label">
                                <div>{{ $label }}</div>
                                <div class="xsh-hint">{{ $m['display_mode'] ?? '' }}</div>
                            </label>
                            @endif
                        @endforeach
                    </div>
                    <div class="xsh-actions">
                        <button type="submit" class="xs-btn xs-btn-primary xsh-btn-main">Tampilkan QR / rekening</button>
                    </div>
                </form>
            @endif
        @else
            @php $disp = $order->payment_display ?? []; @endphp
            <h2 style="font-size:1rem;margin:1.25rem 0 0.5rem">Bayar tepat <span class="xsh-total" style="font-size:1.25rem">Rp{{ number_format($order->expected_amount, 0, ',', '.') }}</span></h2>
            @if (!empty($disp['qr_image_url']) || !empty($disp['qr_url']))
                <img src="{{ $disp['qr_image_url'] ?? $disp['qr_url'] }}" alt="QRIS" class="xsh-qr">
            @endif
            @if (!empty($disp['account_number']))
                <p class="xsh-hint">No. rekening / wallet: <strong>{{ $disp['account_number'] }}</strong>
                @if(!empty($disp['account_name'])) · a/n {{ $disp['account_name'] }} @endif
                </p>
            @endif
            <div class="xsh-actions">
                <button type="button" class="xs-btn xs-btn-primary xsh-btn-main" id="xdRefreshPay">Refresh pembayaran</button>
                <p class="xsh-hint xsh-actions-hint" id="xdRefreshHint">Setelah transfer, klik refresh untuk cek status (otomatis setiap beberapa detik).</p>
            </div>
        @endif
    </div>
</section>

<div id="xdProcessing" class="xsh-processing" style="display:none">
    <div class="xsh-processing-inner">
        <p class="xsh-title" id="xdProcTitle">Memproses pembayaran…</p>
        <p class="xsh-sub" id="xdProcSub">Tunggu sebentar</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    document.querySelectorAll('.xsh-method input[type=radio]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            var form = radio.closest('form');
            form.querySelectorAll('input.xd-pm-label').forEach(function (h) { h.disabled = true; });
            var hidden = radio.parentElement.querySelector('input.xd-pm-label');
            if (hidden) { hidden.disabled = false; hidden.name = 'payment_method_label'; hidden.value = radio.parentElement.querySelector('div').textContent.trim(); }
        });
    });

    var statusUrl = @json(route('xd.shop.invoice.status', $order));
    var completeUrl = @json(route('xd.shop.complete', $order));
    var poll;
  var refreshing = false;
    function tick(manual) {
        if (refreshing) return;
        refreshing = true;
        var hint = document.getElementById('xdRefreshHint');
        if (manual && hint) hint.textContent = 'Memeriksa status pembayaran…';
        fetch(statusUrl, {headers: {'Accept': 'application/json'}})
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d.status === 'paid' || d.status === 'provisioning') {
                    document.getElementById('xdProcessing').style.display = 'flex';
                    document.getElementById('xdProcTitle').textContent = 'Pembayaran diterima';
                    document.getElementById('xdProcSub').textContent = 'Membuat server panel…';
                } else if (manual && hint) {
                    hint.textContent = 'Belum terdeteksi. Pastikan nominal tepat, lalu refresh lagi.';
                }
                if (d.status === 'completed') {
                    window.location.href = completeUrl;
                }
            })
            .catch(function () {
                if (manual && hint) hint.textContent = 'Gagal cek status. Coba refresh lagi.';
            })
            .finally(function () { refreshing = false; });
    }
    var refreshBtn = document.getElementById('xdRefreshPay');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () { tick(true); });
    }
    @if($hasPayment && !in_array($order->status, [OrderStatus::COMPLETED, OrderStatus::FAILED, OrderStatus::EXPIRED]))
    tick(false);
    poll = setInterval(function () { tick(false); }, 5000);
    @endif
})();
</script>
@endpush
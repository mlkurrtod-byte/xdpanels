@extends('xdpanel.site.layout')

@section('title', 'Pesan ' . $plan->name)

@push('head')
    <link rel="stylesheet" href="/xdpanel/shop.css?v={{ @filemtime(public_path('xdpanel/shop.css')) }}">
@endpush

@section('content')
<section class="xsh-wrap">
    <div class="xsh-card">
        <h1 class="xsh-title">Pesan {{ $plan->name }}</h1>
        <p class="xsh-sub">{{ $plan->formattedPrice() }}{{ $plan->periodLabel() }} — isi data akun panel Anda.</p>

        @if ($errors->has('order'))
            <div class="xs-alert xs-alert-danger" style="margin-bottom:1rem">{{ $errors->first('order') }}</div>
        @endif

        <form method="POST" action="{{ route('xd.shop.order', $plan) }}" id="xdOrderForm">
            @csrf
            @if ($user)
                <p class="xsh-hint ok">Masuk sebagai <strong>{{ $user->username }}</strong>. Akun & password tidak perlu diisi lagi.</p>
            @else
                <div class="xsh-field">
                    <label for="username">Username panel *</label>
                    <input type="text" name="username" id="username" value="{{ old('username') }}" autocomplete="username" required pattern="[a-z0-9_]{2,32}" maxlength="32">
                    <div id="usernameHint" class="xsh-hint"></div>
                </div>
                <div class="xsh-field">
                    <label for="password">Password *</label>
                    <input type="password" name="password" id="password" minlength="8" required autocomplete="new-password">
                </div>
                <div class="xsh-field">
                    <label for="password_confirmation">Ulangi password *</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" minlength="8" required autocomplete="new-password">
                </div>
                <div class="xsh-field">
                    <label for="email">Email (opsional)</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="Kosong = username@gmail.com">
                </div>
            @endif
            <div class="xsh-field">
                <label for="server_name">Nama server (opsional)</label>
                <input type="text" name="server_name" id="server_name" value="{{ old('server_name') }}" maxlength="40" placeholder="Default dari username + paket">
            </div>
            <button type="submit" class="xs-btn xs-btn-primary xs-btn-block xs-btn-lg">Lanjut ke invoice</button>
        </form>
    </div>
</section>
@endsection

@push('scripts')
    @unless($user)
    <script>
    (function () {
        var input = document.getElementById('username');
        var hint = document.getElementById('usernameHint');
        var timer;
        function check() {
            var u = (input.value || '').toLowerCase().trim();
            if (u.length < 2) { hint.textContent = ''; return; }
            fetch('{{ route('xd.shop.username.check') }}?username=' + encodeURIComponent(u), {headers: {'Accept': 'application/json'}})
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.available) {
                        hint.textContent = 'Username tersedia';
                        hint.className = 'xsh-hint ok';
                    } else {
                        hint.textContent = 'Sudah dipakai. Coba: ' + (d.suggestions || []).join(', ');
                        hint.className = 'xsh-hint bad';
                    }
                });
        }
        input.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(check, 350);
        });
    })();
    </script>
    @endunless
@endpush
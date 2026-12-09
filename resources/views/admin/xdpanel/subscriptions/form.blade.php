@extends('layouts.admin')

@php
    use Pterodactyl\XDPanel\Models\Plan;
    use Pterodactyl\XDPanel\Models\Subscription;
    $status = $subscription?->status();
@endphp

@section('title')
    Langganan · {{ $server->name }}
@endsection

@section('content-header')
    <h1>{{ $server->name }}<small>Atur paket &amp; masa berlaku server ini.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.xd.subscriptions') }}">Langganan</a></li>
        <li class="active">{{ $server->name }}</li>
    </ol>
@endsection

@section('content')
<div class="row">
    <div class="col-md-7">
        <form action="{{ route('admin.xd.subscriptions.update', $server->id) }}" method="POST" id="xdSubscriptionForm">
            @csrf
            @method('PUT')
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">{{ $subscription ? 'Ubah paket' : 'Pasang paket' }}</h3>
                </div>
                <div class="box-body">
                    @if ($plans->isEmpty())
                        <div class="alert alert-warning">Belum ada paket. <a href="{{ route('admin.xd.plans.new') }}">Buat paket dulu</a>.</div>
                    @endif
                    <div class="form-group">
                        <label for="plan_id" class="control-label">Paket <span class="field-required"></span></label>
                        <select name="plan_id" id="plan_id" class="form-control">
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" data-period="{{ $plan->billing_period }}" @selected((int) $selectedPlanId === $plan->id)>
                                    {{ $plan->name }} — {{ $plan->formattedPrice() }}{{ $plan->periodLabel() }} · {{ Plan::formatSize($plan->memory) }} / {{ $plan->cpuLabel() }} / {{ Plan::formatSize($plan->disk) }}{{ $plan->is_active ? '' : ' (nonaktif)' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-muted small">Nama, harga &amp; periode disalin saat disimpan, jadi perubahan harga di katalog tidak memengaruhi langganan ini. Spesifikasi server (RAM/CPU/disk) tidak diubah otomatis — atur di tab <a href="{{ route('admin.servers.view.build', $server->id) }}">Build Configuration</a>.</p>
                    </div>
                    <div class="row">
                        <div class="form-group col-sm-6">
                            <label for="starts_at" class="control-label">Mulai <span class="field-required"></span></label>
                            <input type="date" name="starts_at" id="starts_at" class="form-control" value="{{ $startsAt }}">
                        </div>
                        <div class="form-group col-sm-6">
                            <label for="expires_at" class="control-label">Berlaku sampai <span class="field-required"></span></label>
                            <input type="date" name="expires_at" id="expires_at" class="form-control" value="{{ $expiresAt }}" @disabled($noExpiry)>
                            <p class="text-muted small">Server disuspend otomatis setelah tanggal ini (akhir hari).</p>
                        </div>
                    </div>
                    <input type="hidden" name="no_expiry" value="0">
                    <label class="xd-check"><input type="checkbox" name="no_expiry" id="no_expiry" value="1" @checked($noExpiry)> Tanpa batas waktu (tidak pernah disuspend otomatis)</label>
                </div>
                <div class="box-footer">
                    <button type="button" class="btn btn-sm btn-default" id="xdFillPeriod"><i class="fa fa-magic"></i> Isi 1 periode dari tanggal mulai</button>
                    <button type="submit" class="btn btn-sm btn-primary pull-right" @disabled($plans->isEmpty())>Simpan</button>
                </div>
            </div>
        </form>
    </div>
    <div class="col-md-5">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Status saat ini</h3>
            </div>
            <div class="box-body">
                <dl class="xd-dl">
                    <dt>Pemilik</dt>
                    <dd><a href="{{ route('admin.users.view', $server->owner_id) }}">{{ $server->user->username }}</a> <span class="text-muted">({{ $server->user->email }})</span></dd>
                    <dt>Server</dt>
                    <dd>
                        <a href="{{ route('admin.servers.view', $server->id) }}">{{ $server->name }}</a>
                        @if ($server->isSuspended())<span class="label label-danger">Disuspend</span>@else<span class="label label-success">Tidak disuspend</span>@endif
                    </dd>
                    <dt>Paket</dt>
                    <dd>
                        @if ($subscription)
                            <strong>{{ $subscription->plan_name }}</strong> · {{ $subscription->formattedPrice() }}{{ $subscription->periodLabel() }}
                        @else
                            <span class="text-muted">Belum ada paket</span>
                        @endif
                    </dd>
                    @if ($subscription)
                        <dt>Status</dt>
                        <dd><span class="label {{ in_array($status, ['expired', 'suspended']) ? 'label-danger' : (in_array($status, ['expiring', 'reactivating']) ? 'label-warning' : 'label-success') }}">{{ Subscription::statusLabel($status) }}</span></dd>
                        <dt>Masa berlaku</dt>
                        <dd>{{ Subscription::formatDate($subscription->starts_at) }} – {{ $subscription->expires_at ? Subscription::formatDate($subscription->expires_at) : 'tanpa batas' }}</dd>
                        @if ($subscription->last_renewed_at)
                            <dt>Terakhir diperpanjang</dt>
                            <dd>{{ Subscription::formatDate($subscription->last_renewed_at, 'j F Y H:i') }}</dd>
                        @endif
                    @endif
                </dl>
            </div>
            @if ($subscription)
                <div class="box-footer">
                    @if ($subscription->expires_at)
                        <form action="{{ route('admin.xd.subscriptions.renew', $server->id) }}" method="POST" class="xd-inline xd-renew">
                            @csrf
                            <select name="periods" class="form-control input-sm">
                                @foreach ([1, 2, 3, 6, 12] as $n)
                                    <option value="{{ $n }}">{{ $n }} periode</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-success"><i class="fa fa-refresh"></i> Perpanjang</button>
                        </form>
                    @endif
                    <form action="{{ route('admin.xd.subscriptions.delete', $server->id) }}" method="POST" class="xd-inline pull-right" data-xd-confirm="Lepas paket dari {{ $server->name }}? Server tidak lagi punya masa berlaku.">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-danger"><i class="fa fa-trash-o"></i> Lepas paket</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        (function () {
            var plan = document.getElementById('plan_id');
            var starts = document.getElementById('starts_at');
            var expires = document.getElementById('expires_at');
            var noExpiry = document.getElementById('no_expiry');
            var months = { monthly: 1, quarterly: 3, yearly: 12 };

            function pad(n) { return (n < 10 ? '0' : '') + n; }

            function fillPeriod() {
                if (!plan || !plan.selectedOptions.length || !starts.value) return;
                var parts = starts.value.split('-').map(Number);
                var add = months[plan.selectedOptions[0].getAttribute('data-period')] || 1;
                var target = new Date(parts[0], parts[1] - 1 + add, 1);
                var lastDay = new Date(target.getFullYear(), target.getMonth() + 1, 0).getDate();
                target.setDate(Math.min(parts[2], lastDay));
                expires.value = target.getFullYear() + '-' + pad(target.getMonth() + 1) + '-' + pad(target.getDate());
            }

            document.getElementById('xdFillPeriod').addEventListener('click', function () {
                noExpiry.checked = false;
                expires.disabled = false;
                fillPeriod();
            });
            noExpiry.addEventListener('change', function () { expires.disabled = noExpiry.checked; });
        })();
    </script>
@endsection

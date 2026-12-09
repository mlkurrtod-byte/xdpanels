@extends('layouts.admin')

@php
    use Pterodactyl\XDPanel\Models\Subscription;
    $statusClass = [
        Subscription::STATUS_ACTIVE => 'label-success',
        Subscription::STATUS_EXPIRING => 'label-warning',
        Subscription::STATUS_EXPIRED => 'label-danger',
        Subscription::STATUS_SUSPENDED => 'label-danger',
        Subscription::STATUS_REACTIVATING => 'label-warning',
    ];
@endphp

@section('title')
    Langganan
@endsection

@section('content-header')
    <h1>Langganan<small>Paket aktif tiap server, masa berlaku &amp; suspend otomatis.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">Langganan</li>
    </ol>
@endsection

@section('content')
<div class="row">
    @foreach (['active' => ['fa-check-circle', 'Aktif'], 'expiring' => ['fa-clock-o', 'Segera habis (≤ ' . Subscription::EXPIRING_DAYS . ' hari)'], 'expired' => ['fa-ban', 'Kedaluwarsa'], 'none' => ['fa-question-circle', 'Tanpa paket']] as $key => [$icon, $label])
        <div class="col-xs-6 col-md-3">
            <a href="{{ route('admin.xd.subscriptions', ['status' => $key]) }}" class="xd-substat xd-substat-{{ $key }} {{ $filter === $key ? 'is-current' : '' }}">
                <i class="fa {{ $icon }}"></i>
                <span class="xd-substat-value">{{ $counts[$key] }}</span>
                <span class="xd-substat-label">{{ $label }}</span>
            </a>
        </div>
    @endforeach
</div>
<div class="row">
    <div class="col-xs-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Server &amp; paket</h3>
                <div class="box-tools">
                    <div class="btn-group">
                        @foreach ($filters as $key => $label)
                            <a href="{{ route('admin.xd.subscriptions', $key === 'all' ? [] : ['status' => $key]) }}" class="btn btn-sm btn-default {{ $filter === $key ? 'active' : '' }}">{{ $label }} <span class="text-muted">{{ $counts[$key] }}</span></a>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover xd-table">
                    <thead>
                        <tr>
                            <th>Server</th>
                            <th>Pemilik</th>
                            <th>Paket</th>
                            <th>Berlaku sampai</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($servers as $server)
                            @php $sub = $subscriptions->get($server->id); $status = $sub?->status(); @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('admin.servers.view', $server->id) }}"><strong>{{ $server->name }}</strong></a>
                                    <div class="small text-muted"><code>{{ $server->uuidShort }}</code>@if($server->isSuspended()) &middot; <span class="text-danger">server disuspend</span>@endif</div>
                                </td>
                                <td>
                                    <a href="{{ route('admin.users.view', $server->owner_id) }}">{{ $server->user->username }}</a>
                                    <div class="small text-muted">{{ $server->user->email }}</div>
                                </td>
                                <td>
                                    @if ($sub)
                                        <strong>{{ $sub->plan_name }}</strong>
                                        <div class="small text-muted">{{ $sub->formattedPrice() }}{{ $sub->periodLabel() }}</div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($sub && $sub->expires_at)
                                        {{ Subscription::formatDate($sub->expires_at) }}
                                        @php $days = $sub->daysLeft(); @endphp
                                        <div class="small {{ $days < 0 ? 'text-danger' : ($days <= Subscription::EXPIRING_DAYS ? 'text-warning' : 'text-muted') }}">
                                            {{ $days < 0 ? 'lewat ' . abs($days) . ' hari' : ($days === 0 ? 'habis hari ini' : 'sisa ' . $days . ' hari') }}
                                        </div>
                                    @elseif ($sub)
                                        <span class="text-muted">Tanpa batas</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if ($sub)
                                        <span class="label {{ $statusClass[$status] }}">{{ Subscription::statusLabel($status) }}</span>
                                    @else
                                        <span class="label label-default">Tanpa paket</span>
                                    @endif
                                </td>
                                <td class="text-right xd-nowrap">
                                    @if ($sub && $sub->expires_at)
                                        <form action="{{ route('admin.xd.subscriptions.renew', $server->id) }}" method="POST" class="xd-inline" data-xd-confirm="Perpanjang {{ $server->name }} 1 periode ({{ $sub->formattedPrice() }}{{ $sub->periodLabel() }})?">
                                            @csrf
                                            <button class="btn btn-xs btn-success"><i class="fa fa-refresh"></i> Perpanjang</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.xd.subscriptions.edit', $server->id) }}" class="btn btn-xs btn-default"><i class="fa {{ $sub ? 'fa-pencil' : 'fa-plus' }}"></i> {{ $sub ? 'Atur' : 'Pasang paket' }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center xd-empty">Tidak ada server di kategori ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($servers->hasPages())
                <div class="box-footer with-border">{{ $servers->links() }}</div>
            @endif
            <div class="box-footer small text-muted">
                Server yang lewat masa berlaku disuspend otomatis (dicek tiap 10 menit, butuh cron <code>schedule:run</code>).
                Setelah diperpanjang, server yang disuspend <em>oleh sistem</em> aktif kembali otomatis; suspend manual oleh admin tidak diubah.
            </div>
        </div>
    </div>
</div>
@endsection

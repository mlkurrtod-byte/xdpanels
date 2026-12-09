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
    Subscriptions
@endsection

@section('content-header')
    <h1>Subscriptions<small>Active plan per server, expiry dates &amp; automatic suspension.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">Subscriptions</li>
    </ol>
@endsection

@section('content')
<div class="row">
    @foreach (['active' => ['fa-check-circle', 'Active'], 'expiring' => ['fa-clock-o', 'Expiring soon (≤ ' . Subscription::EXPIRING_DAYS . ' days)'], 'expired' => ['fa-ban', 'Expired'], 'none' => ['fa-question-circle', 'No plan']] as $key => [$icon, $label])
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
                <h3 class="box-title">Servers &amp; plans</h3>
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
                            <th>Owner</th>
                            <th>Plan</th>
                            <th>Expires</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($servers as $server)
                            @php $sub = $subscriptions->get($server->id); $status = $sub?->status(); @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('admin.servers.view', $server->id) }}"><strong>{{ $server->name }}</strong></a>
                                    <div class="small text-muted"><code>{{ $server->uuidShort }}</code>@if($server->isSuspended()) &middot; <span class="text-danger">server suspended</span>@endif</div>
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
                                            {{ $days < 0 ? abs($days) . ' days overdue' : ($days === 0 ? 'expires today' : $days . ' days left') }}
                                        </div>
                                    @elseif ($sub)
                                        <span class="text-muted">No expiry</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if ($sub)
                                        <span class="label {{ $statusClass[$status] }}">{{ Subscription::statusLabel($status) }}</span>
                                    @else
                                        <span class="label label-default">No plan</span>
                                    @endif
                                </td>
                                <td class="text-right xd-nowrap">
                                    @if ($sub && $sub->expires_at)
                                        <form action="{{ route('admin.xd.subscriptions.renew', $server->id) }}" method="POST" class="xd-inline" data-xd-confirm="Renew {{ $server->name }} for 1 period ({{ $sub->formattedPrice() }}{{ $sub->periodLabel() }})?">
                                            @csrf
                                            <button class="btn btn-xs btn-success"><i class="fa fa-refresh"></i> Renew</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.xd.subscriptions.edit', $server->id) }}" class="btn btn-xs btn-default"><i class="fa {{ $sub ? 'fa-pencil' : 'fa-plus' }}"></i> {{ $sub ? 'Manage' : 'Assign plan' }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center xd-empty">No servers in this category.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($servers->hasPages())
                <div class="box-footer with-border">{{ $servers->links() }}</div>
            @endif
            <div class="box-footer small text-muted">
                Servers past their expiry date are suspended automatically (checked every 10 minutes, requires the <code>schedule:run</code> cron).
                After renewal, servers suspended <em>by the system</em> are reactivated automatically; manual suspensions by an admin are left untouched.
            </div>
        </div>
    </div>
</div>
@endsection

@extends('layouts.admin')

@php
    use Pterodactyl\XDPanel\Models\Plan;
    use Pterodactyl\XDPanel\Models\Subscription;
    $status = $subscription?->status();
@endphp

@section('title')
    Subscription · {{ $server->name }}
@endsection

@section('content-header')
    <h1>{{ $server->name }}<small>Manage this server's plan &amp; expiry date.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.xd.subscriptions') }}">Subscriptions</a></li>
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
                    <h3 class="box-title">{{ $subscription ? 'Change plan' : 'Assign plan' }}</h3>
                </div>
                <div class="box-body">
                    @if ($plans->isEmpty())
                        <div class="alert alert-warning">No plans yet. <a href="{{ route('admin.xd.plans.new') }}">Create a plan first</a>.</div>
                    @endif
                    <div class="form-group">
                        <label for="plan_id" class="control-label">Plan <span class="field-required"></span></label>
                        <select name="plan_id" id="plan_id" class="form-control">
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" data-period="{{ $plan->billing_period }}" @selected((int) $selectedPlanId === $plan->id)>
                                    {{ $plan->name }} — {{ $plan->formattedPrice() }}{{ $plan->periodLabel(true) }} · {{ Plan::formatSize($plan->memory) }} / {{ $plan->cpuLabel() }} / {{ Plan::formatSize($plan->disk) }}{{ $plan->is_active ? '' : ' (inactive)' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-muted small">The name, price &amp; period are copied when saved, so later catalog price changes do not affect this subscription. Server resources (RAM/CPU/disk) are not changed automatically — adjust them in the <a href="{{ route('admin.servers.view.build', $server->id) }}">Build Configuration</a> tab.</p>
                    </div>
                    <div class="row">
                        <div class="form-group col-sm-6">
                            <label for="starts_at" class="control-label">Starts <span class="field-required"></span></label>
                            <input type="date" name="starts_at" id="starts_at" class="form-control" value="{{ $startsAt }}">
                        </div>
                        <div class="form-group col-sm-6">
                            <label for="expires_at" class="control-label">Expires <span class="field-required"></span></label>
                            <input type="date" name="expires_at" id="expires_at" class="form-control" value="{{ $expiresAt }}" @disabled($noExpiry)>
                            <p class="text-muted small">The server is suspended automatically after this date (end of day).</p>
                        </div>
                    </div>
                    <input type="hidden" name="no_expiry" value="0">
                    <label class="xd-check"><input type="checkbox" name="no_expiry" id="no_expiry" value="1" @checked($noExpiry)> No expiry (never suspended automatically)</label>
                </div>
                <div class="box-footer">
                    <button type="button" class="btn btn-sm btn-default" id="xdFillPeriod"><i class="fa fa-magic"></i> Fill 1 period from start date</button>
                    <button type="submit" class="btn btn-sm btn-primary pull-right" @disabled($plans->isEmpty())>Save</button>
                </div>
            </div>
        </form>
    </div>
    <div class="col-md-5">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Current status</h3>
            </div>
            <div class="box-body">
                <dl class="xd-dl">
                    <dt>Owner</dt>
                    <dd><a href="{{ route('admin.users.view', $server->owner_id) }}">{{ $server->user->username }}</a> <span class="text-muted">({{ $server->user->email }})</span></dd>
                    <dt>Server</dt>
                    <dd>
                        <a href="{{ route('admin.servers.view', $server->id) }}">{{ $server->name }}</a>
                        @if ($server->isSuspended())<span class="label label-danger">Suspended</span>@else<span class="label label-success">Not suspended</span>@endif
                    </dd>
                    <dt>Plan</dt>
                    <dd>
                        @if ($subscription)
                            <strong>{{ $subscription->plan_name }}</strong> · {{ $subscription->formattedPrice() }}{{ $subscription->periodLabel() }}
                        @else
                            <span class="text-muted">No plan yet</span>
                        @endif
                    </dd>
                    @if ($subscription)
                        <dt>Status</dt>
                        <dd><span class="label {{ in_array($status, ['expired', 'suspended']) ? 'label-danger' : (in_array($status, ['expiring', 'reactivating']) ? 'label-warning' : 'label-success') }}">{{ Subscription::statusLabel($status) }}</span></dd>
                        <dt>Period</dt>
                        <dd>{{ Subscription::formatDate($subscription->starts_at) }} – {{ $subscription->expires_at ? Subscription::formatDate($subscription->expires_at) : 'no expiry' }}</dd>
                        @if ($subscription->last_renewed_at)
                            <dt>Last renewed</dt>
                            <dd>{{ Subscription::formatDate($subscription->last_renewed_at, 'M j, Y H:i') }}</dd>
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
                                    <option value="{{ $n }}">{{ $n }} {{ $n === 1 ? 'period' : 'periods' }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-success"><i class="fa fa-refresh"></i> Renew</button>
                        </form>
                    @endif
                    <form action="{{ route('admin.xd.subscriptions.delete', $server->id) }}" method="POST" class="xd-inline pull-right" data-xd-confirm="Remove the plan from {{ $server->name }}? The server will no longer have an expiry date.">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-danger"><i class="fa fa-trash-o"></i> Remove plan</button>
                    </form>
                </div>
            @endif
        </div>
        {{-- XD Panel: custom domain per server --}}
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Custom domains</h3>
            </div>
            <form action="{{ route('admin.xd.subscriptions.domains', $server->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="box-body">
                    <p class="text-muted small">
                        Using {{ $domains->count() }} of {{ $domainSettings->limit() }}
                        (limit from {{ $domainSettings->limitSource() }}).
                        The owner can turn domains on/off from the panel; it is off by default.
                    </p>
                    <div class="row">
                        <div class="form-group col-sm-6">
                            <label for="domain_limit" class="control-label">Limit override</label>
                            <input type="number" name="domain_limit" id="domain_limit" min="0" max="100" class="form-control" value="{{ old('domain_limit', $domainSettings->domain_limit) }}" placeholder="Follow plan">
                            <p class="text-muted small">Leave empty to use the plan value (or {{ config('xdpanel.domains.default_limit') }} without a plan).</p>
                        </div>
                        <div class="form-group col-sm-6">
                            <label class="control-label">Status</label>
                            <input type="hidden" name="domains_enabled" value="0">
                            <label class="xd-check"><input type="checkbox" name="domains_enabled" value="1" @checked($domainSettings->enabled)> Custom domains on</label>
                        </div>
                    </div>
                    @if ($domains->isNotEmpty())
                        <table class="table table-condensed" style="margin-bottom:0">
                            <tbody>
                                @foreach ($domains as $d)
                                    @php($st = $d->status($domainSettings->enabled))
                                    <tr>
                                        <td style="word-break:break-all">{{ $d->domain }}</td>
                                        <td><span class="label {{ $st === 'active' ? 'label-success' : ($st === 'disabled' ? 'label-default' : 'label-warning') }}">{{ ucfirst($st) }}</span></td>
                                        <td class="text-right">
                                            <button type="submit" form="xdDomainDelete{{ $d->id }}" class="btn btn-xs btn-danger" title="Remove"><i class="fa fa-trash-o"></i></button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-sm btn-primary pull-right">Save domain settings</button>
                </div>
            </form>
            @foreach ($domains as $d)
                <form id="xdDomainDelete{{ $d->id }}" action="{{ route('admin.xd.subscriptions.domains.delete', [$server->id, $d->id]) }}" method="POST" class="hidden" data-xd-confirm="Remove {{ $d->domain }}? It stops working right away.">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach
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

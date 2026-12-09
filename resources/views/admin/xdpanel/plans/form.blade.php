@extends('layouts.admin')

@php
    /** @var \Pterodactyl\XDPanel\Models\Plan $plan */
    $editing = $plan->exists;
    $field = fn (string $key, $default = '') => old($key, $plan->{$key} ?? $default);
@endphp

@section('title')
    {{ $editing ? 'Edit ' . $plan->name : 'New Plan' }}
@endsection

@section('content-header')
    <h1>{{ $editing ? $plan->name : 'New Plan' }}<small>{{ $editing ? 'Update the price & resources of this plan.' : 'Add a plan to the pricing page.' }}</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.xd.plans') }}">Plans</a></li>
        <li class="active">{{ $editing ? 'Edit' : 'New' }}</li>
    </ol>
@endsection

@section('content')
<form action="{{ $editing ? route('admin.xd.plans.update', $plan->id) : route('admin.xd.plans') }}" method="POST">
    @csrf
    @if ($editing) @method('PATCH') @endif
    <div class="row">
        <div class="col-md-6">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Details &amp; Pricing</h3></div>
                <div class="box-body">
                    <div class="form-group">
                        <label for="pName" class="control-label">Plan name <span class="field-required"></span></label>
                        <input type="text" id="pName" name="name" class="form-control" value="{{ $field('name') }}" placeholder="XD Pro" required>
                    </div>
                    <div class="form-group">
                        <label for="pSlug" class="control-label">Slug <span class="field-required"></span></label>
                        <input type="text" id="pSlug" name="slug" class="form-control" value="{{ $field('slug') }}" placeholder="pro" required>
                        <p class="help-block">Lowercase letters, numbers and dashes. Used as the plan ID (e.g. for orders later).</p>
                    </div>
                    <div class="form-group">
                        <label for="pTagline" class="control-label">Tagline</label>
                        <input type="text" id="pTagline" name="tagline" class="form-control" value="{{ $field('tagline') }}" placeholder="Large bots & multi-service">
                    </div>
                    <div class="row">
                        <div class="form-group col-sm-7">
                            <label for="pPrice" class="control-label">Price (IDR) <span class="field-required"></span></label>
                            <div class="input-group">
                                <span class="input-group-addon">Rp</span>
                                <input type="number" id="pPrice" name="price" min="0" step="500" class="form-control" value="{{ $field('price') }}" required>
                            </div>
                            <p class="help-block">Shown on the website as <strong id="pPricePreview">-</strong></p>
                        </div>
                        <div class="form-group col-sm-5">
                            <label for="pPeriod" class="control-label">Billing period</label>
                            <select id="pPeriod" name="billing_period" class="form-control">
                                @foreach (['monthly' => 'Monthly', 'quarterly' => 'Every 3 months', 'yearly' => 'Yearly'] as $value => $label)
                                    <option value="{{ $value }}" @selected($field('billing_period', 'monthly') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="box">
                <div class="box-header with-border"><h3 class="box-title">Website Display</h3></div>
                <div class="box-body">
                    <div class="form-group">
                        <label for="pFeatures" class="control-label">Extra features</label>
                        <textarea id="pFeatures" name="features" rows="4" class="form-control" placeholder="One feature per line">{{ old('features', implode("\n", $plan->features ?? [])) }}</textarea>
                        <p class="help-block">Optional. Shown as a list on the plan card. Only list claims that are actually true.</p>
                    </div>
                    <div class="row">
                        <div class="form-group col-sm-4">
                            <label for="pSort" class="control-label">Order</label>
                            <input type="number" id="pSort" name="sort" min="0" class="form-control" value="{{ $field('sort', 0) }}">
                        </div>
                        <div class="form-group col-sm-8">
                            <label class="control-label">Status</label>
                            <input type="hidden" name="is_active" value="0">
                            <label class="xd-check"><input type="checkbox" name="is_active" value="1" @checked($field('is_active', true))> Active (shown on the website)</label>
                            <input type="hidden" name="featured" value="0">
                            <label class="xd-check"><input type="checkbox" name="featured" value="1" @checked($field('featured', false))> "Featured" badge</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="box">
                <div class="box-header with-border"><h3 class="box-title">Resources</h3></div>
                <div class="box-body">
                    <div class="row">
                        @foreach ([
                            ['memory', 'RAM', 'MB', 128, '1024 MB = 1 GB'],
                            ['cpu', 'CPU', '%', 10, '100% = 1 vCPU'],
                            ['disk', 'Disk', 'MB', 256, '10240 MB = 10 GB'],
                            ['swap', 'Swap', 'MB', -1, '0 = no swap, -1 = unlimited'],
                            ['io', 'Block IO weight', null, 10, '10–1000, default 500'],
                        ] as [$key, $label, $unit, $min, $hint])
                            <div class="form-group col-sm-6">
                                <label for="p_{{ $key }}" class="control-label">{{ $label }} <span class="field-required"></span></label>
                                <div class="{{ $unit ? 'input-group' : '' }}">
                                    <input type="number" id="p_{{ $key }}" name="{{ $key }}" min="{{ $min }}" class="form-control" value="{{ $field($key) }}" required>
                                    @if ($unit)<span class="input-group-addon">{{ $unit }}</span>@endif
                                </div>
                                <p class="help-block">{{ $hint }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="box">
                <div class="box-header with-border"><h3 class="box-title">Shop / provisioning</h3></div>
                <div class="box-body">
                    <div class="form-group">
                        <label>Egg (runtime server)</label>
                        <select name="egg_id" class="form-control">
                            <option value="">Pakai default shop</option>
                            @foreach ($eggs as $egg)
                                <option value="{{ $egg->id }}" @selected($field('egg_id') == $egg->id)>{{ $egg->nest->name }} — {{ $egg->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="form-group col-sm-6">
                            <label>Location (auto deploy)</label>
                            <select name="location_id" class="form-control">
                                <option value="">Default shop</option>
                                @foreach ($locations as $loc)
                                    <option value="{{ $loc->id }}" @selected($field('location_id') == $loc->id)>{{ $loc->short }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-sm-6">
                            <label>Node (fixed allocation)</label>
                            <select name="node_id" class="form-control">
                                <option value="">Auto</option>
                                @foreach ($nodes as $node)
                                    <option value="{{ $node->id }}" @selected($field('node_id') == $node->id)>{{ $node->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Server name template</label>
                        <input type="text" name="server_name_template" class="form-control" value="{{ $field('server_name_template', '{user}-{plan}') }}" placeholder="{user}-{plan}">
                    </div>
                </div>
            </div>
            <div class="box">
                <div class="box-header with-border"><h3 class="box-title">Feature Limits</h3></div>
                <div class="box-body">
                    <div class="row">
                        @foreach (['databases' => 'Databases', 'backups' => 'Backups', 'allocations' => 'Ports', 'domains' => 'Custom domains'] as $key => $label)
                            <div class="form-group col-sm-3">
                                <label for="p_{{ $key }}" class="control-label">{{ $label }}</label>
                                <input type="number" id="p_{{ $key }}" name="{{ $key }}" min="0" class="form-control" value="{{ $field($key, 0) }}" required>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="box">
        <div class="box-footer xd-form-actions">
            <a href="{{ route('admin.xd.plans') }}" class="btn btn-default">Cancel</a>
            <button type="submit" class="btn btn-primary">{{ $editing ? 'Save Changes' : 'Create Plan' }}</button>
        </div>
    </div>
</form>
@endsection

@section('footer-scripts')
    @parent
    <script>
        (function () {
            var input = document.getElementById('pPrice');
            var out = document.getElementById('pPricePreview');
            var period = document.getElementById('pPeriod');
            var labels = { monthly: '/bulan', quarterly: '/3 bulan', yearly: '/tahun' };
            function render() {
                var n = parseInt(input.value, 10);
                out.textContent = isNaN(n) ? '-' : 'Rp' + n.toLocaleString('id-ID') + labels[period.value];
            }
            input.addEventListener('input', render);
            period.addEventListener('change', render);
            render();
        })();
    </script>
@endsection

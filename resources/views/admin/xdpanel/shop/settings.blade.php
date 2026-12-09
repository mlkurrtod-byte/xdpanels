@extends('layouts.admin')

@section('title', 'Shop settings')

@section('content-header')
    <h1>Shop<small>CekPay & provisioning defaults</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">Shop settings</li>
    </ol>
@endsection

@section('content')
<form action="{{ route('admin.xd.shop.settings.update') }}" method="POST">
    @csrf
    @method('PUT')
    <div class="row">
        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">CekPay</h3></div>
                <div class="box-body">
                    <div class="checkbox">
                        <label><input type="checkbox" name="shop_enabled" value="1" @checked($settings->shop_enabled)> Enable shop checkout</label>
                    </div>
                    <div class="form-group">
                        <label>Base URL</label>
                        <input type="url" name="cekpay_base_url" class="form-control" value="{{ old('cekpay_base_url', $settings->cekpay_base_url) }}">
                    </div>
                    <div class="form-group">
                        <label>API key (CekPay) <span class="text-muted">— kosongkan jika tidak mengubah</span></label>
                        <input type="password" name="cekpay_api_key" class="form-control" autocomplete="new-password" placeholder="pk_live_…">
                    </div>
                    <div class="form-group">
                        <label>Webhook secret <span class="text-muted">— optional</span></label>
                        <input type="password" name="cekpay_webhook_secret" class="form-control" autocomplete="new-password">
                    </div>
                    <p class="help-block">Webhook URL (daftarkan di dashboard CekPay):<br><code>{{ $webhookUrl }}</code></p>
                </div>
            </div>
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Pterodactyl API (opsional)</h3></div>
                <div class="box-body">
                    <p class="help-block">Provisioning v1 memakai service internal. Kunci ini disimpan untuk PTLA/PTLC bila diperlukan integrasi HTTP nanti.</p>
                    <div class="form-group">
                        <label>PTLA — Application API key</label>
                        <input type="password" name="ptero_application_api_key" class="form-control" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label>PTLC — Client API key</label>
                        <input type="password" name="ptero_client_api_key" class="form-control" autocomplete="new-password">
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Defaults provisioning</h3></div>
                <div class="box-body">
                    <div class="form-group">
                        <label>Default egg</label>
                        <select name="default_egg_id" class="form-control">
                            <option value="">— Pilih per plan —</option>
                            @foreach ($eggs as $egg)
                                <option value="{{ $egg->id }}" @selected($settings->default_egg_id == $egg->id)>{{ $egg->nest->name }} — {{ $egg->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Default location</label>
                        <select name="default_location_id" class="form-control">
                            <option value="">—</option>
                            @foreach ($locations as $loc)
                                <option value="{{ $loc->id }}" @selected($settings->default_location_id == $loc->id)>{{ $loc->short }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Default node (opsional, pakai allocation di node ini)</label>
                        <select name="default_node_id" class="form-control">
                            <option value="">Auto di location</option>
                            @foreach ($nodes as $node)
                                <option value="{{ $node->id }}" @selected($settings->default_node_id == $node->id)>{{ $node->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Save</button>
                    <a href="{{ route('admin.xd.shop.orders') }}" class="btn btn-default btn-block">View orders</a>
                </div>
            </div>
        </div>
    </div>
</form>
<form action="{{ route('admin.xd.shop.settings.test') }}" method="POST" class="mt-2">
    @csrf
    <button type="submit" class="btn btn-sm btn-success">Test CekPay connection</button>
</form>
@endsection
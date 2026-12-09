@extends('layouts.admin')

@section('title', 'Shop orders')

@section('content-header')
    <h1>Orders<small>Checkout &amp; provisioning</small></h1>
@endsection

@section('content')
<div class="box box-primary">
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>UUID</th>
                    <th>Plan</th>
                    <th>User</th>
                    <th>Status</th>
                    <th>Amount</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                <tr>
                    <td>{{ $order->id }}</td>
                    <td><code>{{ \Illuminate\Support\Str::limit($order->uuid, 13) }}</code></td>
                    <td>{{ $order->plan->name ?? '—' }}</td>
                    <td>{{ $order->requested_username ?? $order->user_id }}</td>
                    <td>{{ \Pterodactyl\XDPanel\Shop\Enums\OrderStatus::label($order->status) }}</td>
                    <td>{{ $order->expected_amount ? 'Rp'.number_format($order->expected_amount,0,',','.') : 'Rp'.number_format($order->amount,0,',','.') }}</td>
                    <td>
                        <a href="{{ route('xd.shop.invoice', $order) }}" target="_blank" class="btn btn-xs btn-default">Invoice</a>
                        @if(in_array($order->status, ['failed', 'paid']))
                        <form action="{{ route('admin.xd.shop.orders.retry', $order) }}" method="POST" class="xd-inline">
                            @csrf
                            <button class="btn btn-xs btn-warning">Retry</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())
    <div class="box-footer">{{ $orders->links() }}</div>
    @endif
</div>
@endsection
@extends('layouts.admin')

@section('title')
    Plans
@endsection

@section('content-header')
    <h1>Plans<small>Hosting plans shown on the landing page &amp; pricing page.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">Plans</li>
    </ol>
@endsection

@section('content')
<div class="row">
    <div class="col-xs-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">All Plans</h3>
                <div class="box-tools">
                    <a href="{{ route('xd.plans') }}" target="_blank" rel="noopener" class="btn btn-sm btn-default"><i class="fa fa-external-link"></i> View on website</a>
                    <a href="{{ route('admin.xd.plans.new') }}" class="btn btn-sm btn-primary"><i class="fa fa-plus"></i> New Plan</a>
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover xd-table">
                    <thead>
                        <tr>
                            <th style="width: 90px;">Order</th>
                            <th>Plan</th>
                            <th>Price</th>
                            <th>RAM / CPU / Disk</th>
                            <th class="hidden-xs">DB / Backups / Ports</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($plans as $plan)
                            <tr class="{{ $plan->is_active ? '' : 'xd-row-muted' }}">
                                <td>
                                    <div class="xd-order">
                                        <form action="{{ route('admin.xd.plans.move', [$plan->id, 'up']) }}" method="POST" class="xd-inline">
                                            @csrf
                                            <button class="btn btn-xs btn-default" title="Move up" @if($loop->first) disabled @endif><i class="fa fa-arrow-up"></i></button>
                                        </form>
                                        <form action="{{ route('admin.xd.plans.move', [$plan->id, 'down']) }}" method="POST" class="xd-inline">
                                            @csrf
                                            <button class="btn btn-xs btn-default" title="Move down" @if($loop->last) disabled @endif><i class="fa fa-arrow-down"></i></button>
                                        </form>
                                    </div>
                                </td>
                                <td>
                                    <a href="{{ route('admin.xd.plans.edit', $plan->id) }}"><strong>{{ $plan->name }}</strong></a>
                                    @if ($plan->featured)<span class="label label-primary">Featured</span>@endif
                                    <div class="small text-muted"><code>{{ $plan->slug }}</code> @if($plan->tagline) &middot; {{ $plan->tagline }} @endif</div>
                                </td>
                                <td><strong>{{ $plan->formattedPrice() }}</strong> <span class="text-muted small">{{ $plan->periodLabel(true) }}</span></td>
                                <td>{{ \Pterodactyl\XDPanel\Models\Plan::formatSize($plan->memory) }} &middot; {{ $plan->cpuLabel() }} &middot; {{ \Pterodactyl\XDPanel\Models\Plan::formatSize($plan->disk) }}</td>
                                <td class="hidden-xs">{{ $plan->databases }} / {{ $plan->backups }} / {{ $plan->allocations }}</td>
                                <td class="text-center">
                                    <form action="{{ route('admin.xd.plans.toggle', $plan->id) }}" method="POST" class="xd-inline">
                                        @csrf
                                        <button class="label {{ $plan->is_active ? 'label-success' : 'label-default' }} xd-label-btn" title="Click to {{ $plan->is_active ? 'deactivate' : 'activate' }}">
                                            {{ $plan->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="text-right xd-nowrap">
                                    <a href="{{ route('admin.xd.plans.edit', $plan->id) }}" class="btn btn-xs btn-default"><i class="fa fa-pencil"></i> Edit</a>
                                    <form action="{{ route('admin.xd.plans.delete', $plan->id) }}" method="POST" class="xd-inline" data-xd-confirm="Delete plan {{ $plan->name }}? This cannot be undone.">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-xs btn-danger"><i class="fa fa-trash-o"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center xd-empty">No plans yet. <a href="{{ route('admin.xd.plans.new') }}">Create the first plan</a>.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="box-footer small text-muted">
                Inactive plans are hidden from the website. The order here is the order on the pricing page.
            </div>
        </div>
    </div>
</div>
@endsection

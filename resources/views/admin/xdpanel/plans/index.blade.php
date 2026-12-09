@extends('layouts.admin')

@section('title')
    Plans
@endsection

@section('content-header')
    <h1>Plans<small>Paket hosting yang tampil di landing page &amp; halaman harga.</small></h1>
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
                <h3 class="box-title">Daftar Paket</h3>
                <div class="box-tools">
                    <a href="{{ route('xd.plans') }}" target="_blank" rel="noopener" class="btn btn-sm btn-default"><i class="fa fa-external-link"></i> Lihat di website</a>
                    <a href="{{ route('admin.xd.plans.new') }}" class="btn btn-sm btn-primary"><i class="fa fa-plus"></i> Paket Baru</a>
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover xd-table">
                    <thead>
                        <tr>
                            <th style="width: 90px;">Urutan</th>
                            <th>Paket</th>
                            <th>Harga</th>
                            <th>RAM / CPU / Disk</th>
                            <th class="hidden-xs">DB / Backup / Port</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($plans as $plan)
                            <tr class="{{ $plan->is_active ? '' : 'xd-row-muted' }}">
                                <td>
                                    <div class="xd-order">
                                        <form action="{{ route('admin.xd.plans.move', [$plan->id, 'up']) }}" method="POST" class="xd-inline">
                                            @csrf
                                            <button class="btn btn-xs btn-default" title="Naikkan" @if($loop->first) disabled @endif><i class="fa fa-arrow-up"></i></button>
                                        </form>
                                        <form action="{{ route('admin.xd.plans.move', [$plan->id, 'down']) }}" method="POST" class="xd-inline">
                                            @csrf
                                            <button class="btn btn-xs btn-default" title="Turunkan" @if($loop->last) disabled @endif><i class="fa fa-arrow-down"></i></button>
                                        </form>
                                    </div>
                                </td>
                                <td>
                                    <a href="{{ route('admin.xd.plans.edit', $plan->id) }}"><strong>{{ $plan->name }}</strong></a>
                                    @if ($plan->featured)<span class="label label-primary">Rekomendasi</span>@endif
                                    <div class="small text-muted"><code>{{ $plan->slug }}</code> @if($plan->tagline) &middot; {{ $plan->tagline }} @endif</div>
                                </td>
                                <td><strong>{{ $plan->formattedPrice() }}</strong> <span class="text-muted small">{{ $plan->periodLabel() }}</span></td>
                                <td>{{ \Pterodactyl\XDPanel\Models\Plan::formatSize($plan->memory) }} &middot; {{ $plan->cpuLabel() }} &middot; {{ \Pterodactyl\XDPanel\Models\Plan::formatSize($plan->disk) }}</td>
                                <td class="hidden-xs">{{ $plan->databases }} / {{ $plan->backups }} / {{ $plan->allocations }}</td>
                                <td class="text-center">
                                    <form action="{{ route('admin.xd.plans.toggle', $plan->id) }}" method="POST" class="xd-inline">
                                        @csrf
                                        <button class="label {{ $plan->is_active ? 'label-success' : 'label-default' }} xd-label-btn" title="Klik untuk {{ $plan->is_active ? 'nonaktifkan' : 'aktifkan' }}">
                                            {{ $plan->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="text-right xd-nowrap">
                                    <a href="{{ route('admin.xd.plans.edit', $plan->id) }}" class="btn btn-xs btn-default"><i class="fa fa-pencil"></i> Edit</a>
                                    <form action="{{ route('admin.xd.plans.delete', $plan->id) }}" method="POST" class="xd-inline" data-xd-confirm="Hapus paket {{ $plan->name }}? Tindakan ini tidak bisa dibatalkan.">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-xs btn-danger"><i class="fa fa-trash-o"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center xd-empty">Belum ada paket. <a href="{{ route('admin.xd.plans.new') }}">Buat paket pertama</a>.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="box-footer small text-muted">
                Paket nonaktif tidak tampil di website. Urutan di sini = urutan di halaman harga.
            </div>
        </div>
    </div>
</div>
@endsection

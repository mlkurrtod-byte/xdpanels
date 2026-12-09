@extends('layouts.admin')

@inject('xdStats', 'Pterodactyl\XDPanel\Admin\OverviewStats')

@php
    $servers = $xdStats->servers();
    $counts = $xdStats->counts();
    $nodes = $xdStats->nodes();
    $growth = $xdStats->growth(14);
    $activity = $xdStats->recentActivity(8);
    $dbHealthy = $xdStats->databaseHealthy();
    $pct = fn ($used, $total) => $total > 0 ? min(100, round($used / $total * 100)) : 0;
    $memTotal = array_sum(array_column($nodes, 'memory_total'));
    $memAlloc = array_sum(array_column($nodes, 'memory_allocated'));
    $diskTotal = array_sum(array_column($nodes, 'disk_total'));
    $diskAlloc = array_sum(array_column($nodes, 'disk_allocated'));
    $gb = fn ($mb) => $mb >= 1024 ? number_format($mb / 1024, 1) . ' GB' : $mb . ' MB';
@endphp

@section('title')
    Administration
@endsection

@section('content-header')
    <h1>Administrative Overview<small>Infrastructure at a glance — all figures come from live panel data.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">Overview</li>
    </ol>
@endsection

@section('content')
{{-- System information --}}
<div class="row">
    <div class="col-xs-12">
        <div class="box {{ $version->isLatestPanel() ? 'box-success' : 'box-danger' }}">
            <div class="box-body" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <i class="fa fa-info-circle" style="color:var(--xd-accent-300);font-size:18px;"></i>
                <strong style="color:#fff;">System Information</strong>
                <span>
                @if ($version->isLatestPanel())
                    You are running Pterodactyl Panel version <code>{{ config('app.version') }}</code>. Your panel is up-to-date!
                @else
                    Your panel is <strong>not up-to-date!</strong> The latest version is <a href="https://github.com/Pterodactyl/Panel/releases/v{{ $version->getPanel() }}" target="_blank"><code>{{ $version->getPanel() }}</code></a> and you are currently running version <code>{{ config('app.version') }}</code>. You can find instructions on how to update your panel <a href="https://pterodactyl.io/panel/1.0/updating.html">here</a>.
                @endif
                </span>
            </div>
        </div>
    </div>
</div>
<div class="row xd-quicklinks">
    <div class="col-xs-6 col-sm-3"><a href="{{ $version->getDiscord() }}" class="btn btn-primary"><i class="fa fa-fw fa-support"></i> Get Help <small>(via Discord)</small></a></div>
    <div class="col-xs-6 col-sm-3"><a href="https://pterodactyl.io" class="btn btn-default"><i class="fa fa-fw fa-book"></i> Documentation</a></div>
    <div class="col-xs-6 col-sm-3"><a href="https://github.com/pterodactyl/panel" class="btn btn-default"><i class="fa fa-fw fa-github"></i> GitHub</a></div>
    <div class="col-xs-6 col-sm-3"><a href="{{ $version->getDonations() }}" class="btn btn-default"><i class="fa fa-fw fa-heart-o"></i> Support the Project</a></div>
</div>

{{-- Stat cards --}}
<div class="row">
    <div class="col-sm-6 col-lg-3">
        <div class="xd-stat">
            <div class="xd-stat-icon"><i class="fa fa-server"></i></div>
            <div>
                <div class="xd-stat-label">Servers</div>
                <div class="xd-stat-value">{{ $servers['total'] }}</div>
                <div class="xd-stat-sub">{{ $servers['suspended'] }} suspended &middot; {{ $servers['installing'] }} installing</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="xd-stat">
            <div class="xd-stat-icon"><i class="fa fa-sitemap"></i></div>
            <div>
                <div class="xd-stat-label">Nodes</div>
                <div class="xd-stat-value">{{ $counts['nodes'] }}</div>
                <div class="xd-stat-sub">{{ $counts['locations'] }} location(s)</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="xd-stat">
            <div class="xd-stat-icon"><i class="fa fa-users"></i></div>
            <div>
                <div class="xd-stat-label">Users</div>
                <div class="xd-stat-value">{{ $counts['users'] }}</div>
                <div class="xd-stat-sub">{{ $counts['admins'] }} administrator(s)</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="xd-stat">
            <div class="xd-stat-icon"><i class="fa fa-plug"></i></div>
            <div style="flex:1;">
                <div class="xd-stat-label">Allocations used</div>
                <div class="xd-stat-value">{{ $counts['allocations_used'] }}<small style="font-size:14px;color:var(--xd-gray-500);"> / {{ $counts['allocations_total'] }}</small></div>
                <div class="xd-meter"><span style="width: {{ $pct($counts['allocations_used'], $counts['allocations_total']) }}%"></span></div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    {{-- Growth chart --}}
    <div class="col-lg-8">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-line-chart" style="color:var(--xd-accent-300);margin-right:6px;"></i> Growth — last 14 days</h3>
            </div>
            <div class="box-body">
                <canvas id="xdGrowthChart" height="110"></canvas>
            </div>
        </div>

        {{-- Host resources --}}
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-tachometer" style="color:var(--xd-accent-300);margin-right:6px;"></i> Allocated capacity (all nodes)</h3>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-sm-6">
                        <div class="xd-stat-label">Memory allocated to servers</div>
                        <div style="font-size:20px;color:#fff;font-weight:600;">{{ $gb($memAlloc) }} <small style="color:var(--xd-gray-500);">/ {{ $gb($memTotal) }}</small></div>
                        <div class="xd-meter"><span style="width: {{ $pct($memAlloc, $memTotal) }}%"></span></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="xd-stat-label">Disk allocated to servers</div>
                        <div style="font-size:20px;color:#fff;font-weight:600;">{{ $gb($diskAlloc) }} <small style="color:var(--xd-gray-500);">/ {{ $gb($diskTotal) }}</small></div>
                        <div class="xd-meter"><span style="width: {{ $pct($diskAlloc, $diskTotal) }}%"></span></div>
                    </div>
                </div>
                <div class="callout callout-info" style="margin:18px 0 0;">
                    <i class="fa fa-info-circle"></i>
                    Live host CPU, RAM, disk I/O and network graphs need a metrics collector on each node (e.g. <code>node_exporter</code>).
                    No collector is connected yet, so no live host usage is shown.
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Server status --}}
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-server" style="color:var(--xd-accent-300);margin-right:6px;"></i> Server Status</h3>
                <div class="box-tools"><a href="{{ route('admin.servers') }}" class="btn btn-xs btn-default">View all</a></div>
            </div>
            <div class="box-body">
                @if ($servers['total'] > 0)
                    <canvas id="xdStatusChart" height="170"></canvas>
                @endif
                <ul class="xd-list" style="margin-top:10px;">
                    <li><span><span class="xd-dot ok"></span>Installed</span><strong>{{ $servers['installed'] }}</strong></li>
                    <li><span><span class="xd-dot" style="background:var(--xd-accent-400)"></span>Installing</span><strong>{{ $servers['installing'] }}</strong></li>
                    <li><span><span class="xd-dot warn"></span>Suspended</span><strong>{{ $servers['suspended'] }}</strong></li>
                    <li><span><span class="xd-dot bad"></span>Install failed</span><strong>{{ $servers['failed'] }}</strong></li>
                    <li><span><span class="xd-dot unknown"></span>Transferring / restoring</span><strong>{{ $servers['transferring'] + $servers['restoring'] }}</strong></li>
                </ul>
                <p class="text-muted" style="font-size:12px;margin:10px 0 0;">Running/stopped state is reported live by Wings on each server page.</p>
            </div>
        </div>

        {{-- System health --}}
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-heartbeat" style="color:var(--xd-accent-300);margin-right:6px;"></i> System Health</h3>
            </div>
            <div class="box-body">
                <ul class="xd-list">
                    <li><span><span class="xd-dot ok"></span>Panel</span><span>Online</span></li>
                    <li><span><span class="xd-dot {{ $dbHealthy ? 'ok' : 'bad' }}"></span>Database</span><span>{{ $dbHealthy ? 'Connected' : 'Error' }}</span></li>
                    <li><span><span class="xd-dot unknown"></span>Queue driver</span><span><code>{{ config('queue.default') }}</code></span></li>
                    @forelse ($nodes as $node)
                        <li data-xd-node-health="{{ $node['id'] }}">
                            <span><span class="xd-dot unknown"></span>Wings: {{ $node['name'] }}</span>
                            <span class="xd-health-text text-muted">Checking…</span>
                        </li>
                    @empty
                        <li><span><span class="xd-dot unknown"></span>Wings</span><span class="text-muted">No nodes configured</span></li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row">
    {{-- Nodes --}}
    <div class="col-lg-8">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-sitemap" style="color:var(--xd-accent-300);margin-right:6px;"></i> Nodes</h3>
                <div class="box-tools"><a href="{{ route('admin.nodes') }}" class="btn btn-xs btn-default">Manage</a></div>
            </div>
            <div class="box-body table-responsive no-padding">
                @if (count($nodes))
                    <table class="table table-hover">
                        <thead><tr><th>Node</th><th>Location</th><th>Servers</th><th style="min-width:140px;">Memory</th><th style="min-width:140px;">Disk</th><th>Ports</th></tr></thead>
                        <tbody>
                        @foreach ($nodes as $node)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.nodes.view', $node['id']) }}"><strong>{{ $node['name'] }}</strong></a>
                                    @if($node['maintenance'])<span class="label label-warning">maintenance</span>@endif
                                    <br><small class="text-muted">{{ $node['fqdn'] }}</small>
                                </td>
                                <td>{{ $node['location'] }}</td>
                                <td>{{ $node['servers'] }}</td>
                                <td>
                                    <small>{{ $gb($node['memory_allocated']) }} / {{ $gb($node['memory_total']) }}</small>
                                    <div class="xd-meter"><span style="width: {{ $pct($node['memory_allocated'], $node['memory_total']) }}%"></span></div>
                                </td>
                                <td>
                                    <small>{{ $gb($node['disk_allocated']) }} / {{ $gb($node['disk_total']) }}</small>
                                    <div class="xd-meter"><span style="width: {{ $pct($node['disk_allocated'], $node['disk_total']) }}%"></span></div>
                                </td>
                                <td>{{ $node['allocations_used'] }} / {{ $node['allocations'] }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @else
                    <div style="padding:16px;" class="xd-empty">
                        No nodes yet. <a href="{{ route('admin.nodes.new') }}">Create your first node</a> to start hosting servers.
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Recent activity --}}
    <div class="col-lg-4">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-history" style="color:var(--xd-accent-300);margin-right:6px;"></i> Recent Activity</h3>
            </div>
            <div class="box-body">
                @if ($activity->isEmpty())
                    <div class="xd-empty">No activity recorded yet.</div>
                @else
                    <ul class="xd-list">
                        @foreach ($activity as $log)
                            <li>
                                <span>
                                    <span class="xd-dot {{ str_contains($log->event, 'fail') ? 'bad' : 'ok' }}"></span>
                                    <code style="font-size:11px;">{{ $log->event }}</code>
                                    @if ($log->actor && isset($log->actor->username))
                                        <small class="text-muted">by {{ $log->actor->username }}</small>
                                    @endif
                                </span>
                                <small class="text-muted" title="{{ $log->timestamp }}">{{ $log->timestamp->diffForHumans() }}</small>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('footer-scripts')
    @parent
    {!! Theme::js('vendor/chartjs/chart.min.js?t={cache-version}') !!}
    <script>
    (function () {
        var growth = @json($growth);
        var accent = getComputedStyle(document.documentElement).getPropertyValue('--xd-accent-500').trim() || '#8b5cf6';
        var accentSoft = getComputedStyle(document.documentElement).getPropertyValue('--xd-accent-300').trim() || '#c4b5fd';
        Chart.defaults.global.defaultFontColor = '#857e9b';
        Chart.defaults.global.defaultFontFamily = getComputedStyle(document.body).fontFamily;

        var g = document.getElementById('xdGrowthChart');
        if (g) {
            new Chart(g, {
                type: 'bar',
                data: {
                    labels: growth.labels,
                    datasets: [
                        { label: 'New servers', data: growth.servers, backgroundColor: 'rgba(139, 92, 246, 0.75)', borderColor: accent, borderWidth: 1 },
                        { label: 'New users', data: growth.users, backgroundColor: 'rgba(196, 181, 253, 0.25)', borderColor: accentSoft, borderWidth: 1 }
                    ]
                },
                options: {
                    legend: { labels: { boxWidth: 10 } },
                    scales: {
                        xAxes: [{ gridLines: { color: 'rgba(255,255,255,0.04)' } }],
                        yAxes: [{ gridLines: { color: 'rgba(255,255,255,0.05)' }, ticks: { beginAtZero: true, precision: 0, stepSize: 1 } }]
                    }
                }
            });
        }

        var s = document.getElementById('xdStatusChart');
        if (s) {
            new Chart(s, {
                type: 'doughnut',
                data: {
                    labels: ['Installed', 'Installing', 'Suspended', 'Failed', 'Transferring/Restoring'],
                    datasets: [{
                        data: [{{ $servers['installed'] }}, {{ $servers['installing'] }}, {{ $servers['suspended'] }}, {{ $servers['failed'] }}, {{ $servers['transferring'] + $servers['restoring'] }}],
                        backgroundColor: ['#22c55e', accent, '#f59e0b', '#ef4444', '#655f7a'],
                        borderWidth: 0
                    }]
                },
                options: { cutoutPercentage: 72, legend: { display: false } }
            });
        }

        // Real Wings connectivity check via existing admin endpoint.
        $('[data-xd-node-health]').each(function () {
            var row = $(this), id = row.data('xd-node-health');
            $.ajax({ url: '/admin/nodes/view/' + id + '/system-information', timeout: 6000 })
                .done(function (data) {
                    row.find('.xd-dot').attr('class', 'xd-dot ok');
                    row.find('.xd-health-text').removeClass('text-muted').text('Online · v' + (data.version || '?') + ' · ' + data.system.cpus + ' CPU');
                })
                .fail(function () {
                    row.find('.xd-dot').attr('class', 'xd-dot bad');
                    row.find('.xd-health-text').removeClass('text-muted').text('Unreachable');
                });
        });
    })();
    </script>
@endsection

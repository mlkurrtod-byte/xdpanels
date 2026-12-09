{{-- XDPANEL: foto profil user (tanpa foto -> NO PROFILE). Pakai: @include('xdpanel.avatar', ['user' => $user, 'class' => 'img-circle', 'style' => 'height:20px']) --}}
@php
    $xdAvatarUrl = app(\Pterodactyl\XDPanel\Services\AvatarService::class)->url($user)
        ?? (config('xdpanel.default_avatar') ?: '/xdpanel/no-profile.svg');
@endphp
<img src="{{ $xdAvatarUrl }}" class="{{ $class ?? '' }}" style="object-fit:cover;{{ $style ?? '' }}" alt="{{ $user->username }}">

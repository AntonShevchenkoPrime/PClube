@props(['user'])

@if ($user->avatar_path)
    <img src="{{ route('cabinet.avatar.show') }}" alt="" {{ $attributes->merge(['class' => 'profile-avatar-image']) }}>
@else
    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 2)) }}
@endif

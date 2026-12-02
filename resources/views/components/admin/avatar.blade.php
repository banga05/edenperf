@props(['user', 'size' => 'size-11', 'text' => 'text-sm'])
{{-- Photo de l'utilisateur, ou ses initiales sur la couleur de son rôle --}}
@php $c = $user->role?->colors() ?? \App\Support\PermissionCatalog::color('slate'); @endphp
@if ($user->photo)
    <img src="{{ $user->photoUrl() }}" alt="" {{ $attributes->class([$size, 'shrink-0 rounded-full object-cover']) }}>
@else
    <span {{ $attributes->class([$size, $text, $c[2], 'flex shrink-0 items-center justify-center rounded-full font-display font-semibold text-white']) }}>{{ $user->initials() }}</span>
@endif

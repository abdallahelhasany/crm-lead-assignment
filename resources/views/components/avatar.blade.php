@props(['user'])

<span class="avatar" title="{{ $user->name }}">{{ $user->initials() }}</span>

@props([
    'address',
    'title' => 'Bản đồ Google',
])

{{-- Bản nhúng không cần API key. --}}
<iframe
    src="https://maps.google.com/maps?q={{ urlencode($address) }}&hl=vi&z=16&output=embed"
    title="{{ $title }}"
    loading="lazy"
    referrerpolicy="no-referrer-when-downgrade"
    allowfullscreen
    {{ $attributes->merge(['class' => 'block w-full border-0']) }}></iframe>

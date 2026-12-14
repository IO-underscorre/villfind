{{-- Villfind: the header links to the public site, the footer says why the email arrived. --}}
<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.frontend_url')">
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
{{ __('You received this email because this address is used by an account on :app.', ['app' => config('app.name')]) }}

© {{ date('Y') }} {{ config('app.name') }}. {{ __('Villains for hire, heroes not included.') }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>

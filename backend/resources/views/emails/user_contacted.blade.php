{{-- To a villain's owner, for a message from the contact form (App\Mail\UserContacted). It names the sender, but the message itself is read in the dashboard. --}}
<x-mail::message>
# {{ __(':name wrote to you', ['name' => $name]) }}

{{ __('A client sent a message to your villain through the contact form.') }}

<x-mail::button :url="$url">
{{ __('Read the message') }}
</x-mail::button>

{{ __('The Villfind crew') }}
</x-mail::message>

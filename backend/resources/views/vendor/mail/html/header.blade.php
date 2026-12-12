{{-- Villfind: the light logo on the brand band. The alt text shows where images are blocked. --}}
@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ asset('images/mail/logo.png') }}" class="logo" alt="{{ config('app.name') }}" style="color: #f5f5f5;">
</a>
</td>
</tr>

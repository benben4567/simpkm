@component('mail::layout')
{{-- Header --}}
@slot('header')
@component('mail::header', ['url' => config('app.url')])
{{ config('app.name') }}
@endcomponent
@endslot

{{-- Body --}}
{{ $slot }}

{{-- Subcopy --}}
@isset($subcopy)
@slot('subcopy')
@component('mail::subcopy')
{{ $subcopy }}
@endcomponent
@endslot
@endisset

{{-- Footer --}}
@slot('footer')
@component('mail::footer')
Email ini dikirim otomatis oleh {{ config('app.name') }}, mohon tidak membalas email ini.

© {{ date('Y') }} UPTI ITSK RS dr. Soepraoen
@endcomponent
@endslot
@endcomponent

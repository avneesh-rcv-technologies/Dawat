@php
    $companyFavicon = fn_get_setting('general.company.favicon');
@endphp
@if(is_string($companyFavicon) && trim($companyFavicon) !== '')
    <link rel="icon" href="{{ asset(trim($companyFavicon)) }}">
@endif

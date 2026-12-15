{{-- Titolo, descrizione e anteprima dei link (Open Graph). Usa $title, $description e $image dei layout. --}}
@php
    $siteName = config('app.name', 'UnlimitedDB');
    $pageTitle = filled($title ?? null) ? $title . ' · ' . $siteName : $siteName;
    $pageDescription = filled($description ?? null)
        ? $description
        : 'Catalogo delle carte, mazzi e collezione per Star Wars: Unlimited.';
@endphp
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $pageDescription }}">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $pageDescription }}">
<meta property="og:url" content="{{ url()->current() }}">
@if (filled($image ?? null))
    <meta property="og:image" content="{{ url($image) }}">
    <meta name="twitter:card" content="summary_large_image">
@else
    <meta name="twitter:card" content="summary">
@endif

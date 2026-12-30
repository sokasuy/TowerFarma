{{-- Salinan view paket, ditambah ikon web: partial ini satu-satunya yang dipakai <head> semua layout. --}}
<link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="48x48">
<link rel="icon" href="{{ asset('favicon.svg') }}?v=2" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
{{-- Config-driven colour overrides (primary_color, sidebar_color, navbar_color,
     footer_color). Renders nothing unless at least one is set.

     Emitted unescaped by design: ThemeColors validates every value against a
     strict hex pattern and drops anything else, so the string can only contain
     hex digits, integers and its own hardcoded selectors. Placed after the Vite
     bundle so it wins the cascade, but before @stack('css')/@yield('css') so
     page-level styles can still override it. --}}
@php($adminlteThemeColors = \ColorlibHQ\AdminLte\Support\ThemeColors::styles())

@if ($adminlteThemeColors !== '')
    <style id="adminlte-theme-colors">
{!! $adminlteThemeColors !!}
    </style>
@endif

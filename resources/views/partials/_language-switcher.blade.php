{{--
    One-click toggle to the other language (Arabic <-> English).
    Usage: @include('partials/_language-switcher', ['class' => 'btn-sm ...'])
--}}
@php
    $currentLocale = app()->getLocale();
    $otherLocale = collect(config('app.available_locales'))->keys()->first(fn ($code) => $code !== $currentLocale);
@endphp
@if($otherLocale)
    <a href="{{ route('language.switch', $otherLocale) }}"
       class="btn d-inline-flex align-items-center gap-2 fw-bold {{ $class ?? 'btn-sm btn-light' }}"
       lang="{{ $otherLocale }}"
       title="{{ __('Switch language') }}">
        <i class="fa-solid fa-language fs-3"></i>
        <span>{{ config("app.available_locales.$otherLocale.name") }}</span>
    </a>
@endif

{{ config('app.name', 'AssuredRent') }} — {{ $subject ?? ($title ?? ($heading ?? '')) }}

@yield('content')

@isset($actionUrl)
Continue here: {{ $actionUrl }}
@endisset

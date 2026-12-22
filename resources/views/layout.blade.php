<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="{{ match (\PerfWatch\Laravel\Data\Links::theme()) { 'auto' => 'light dark', 'dark' => 'dark', default => 'light' } }}">
    <title>@yield('title', 'Website performance')</title>
</head>
<body class="pw-body">
    <main class="pw-page">@yield('content')</main>
</body>
</html>

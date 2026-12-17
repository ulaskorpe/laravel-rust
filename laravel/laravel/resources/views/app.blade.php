<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['app-dark' => data_get(auth()->user()?->setting?->appearance, 'dark_light') === 'dark'])>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>KRP Admin Panel / Yönetim Paneli</title>
    <link rel="icon" type="image/png" href="/images/krp-logo-light.png">
    <link href="https://fonts.cdnfonts.com/css/lato" rel="stylesheet">
    @vite('resources/js/main.js')
</head>
<body>
    <div id="app"></div>
</body>
</html>

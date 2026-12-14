<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <base href="/">
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta http-equiv="pragma" content="no-cache" />
    <meta http-equiv="expires" content="0" />
    <meta http-equiv="cache-control" content="max-age=0">
    <meta http-equiv="cache-control" content="no-cache">
    <meta name="robots" content="index, follow" />
    <meta name="description" content="Sailing Tracks" />
    <meta name="keywords" content="Sailing, Segeln, Segel-Törn Tracks, sailing trip tracks, sailing trip map" />
    <title>{{ config('app.name', 'Laravel') }}</title>
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">
    <link rel="preload" as="font">
    <link rel="stylesheet" href="{{ mix('css/app.css') }}?{{ time() }}">
    <link rel="stylesheet" href="{{ mix('css/tracks.css') }}?{{ time() }}">
    @stack('styles')
    @auth()
        <script src="{{ mix('js/app-admin.js') }}?{{ time() }}"></script>
    @endauth
    @guest
        <script src="{{ mix('js/app.js') }}?{{ time() }}"></script>
    @endguest
    @stack('scripts')
</head>
<body>
    <div class="grid-container">
        @auth
            <nav class="navbar navbar-expand-lg navbar-light bg-light">
                <div class="container-fluid">
                    <a class="navbar-brand" href="#"><img id="imgNavbarBrand" src="{{ asset('storage/assets/hooge_parking.jpg') }}" width="100" height="100" alt="Hooge Parking" /></a>
                    <button class="navbar-toggler float-start" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                        <span class="navbar-toggler-icon float-start"></span>
                    </button>
                    <div class="collapse navbar-collapse" id="navbarSupportedContent">
                        <ul class="nav nav-pills me-auto mb-2 mb-lg-0" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link media @active('admin.track-groups.*')" data-bs-toggle="pill" href="{{ route('admin.track-groups.index') }}">Track-Gruppen</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link @active('admin.tracks.*')" data-bs-toggle="pill" href="{{ route('admin.tracks.index') }}">Tracks</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link @active('admin.media.*')" data-bs-toggle="pill" href="{{ route('admin.media.index') }}">Media</a>
                            </li>
                            <li class="nav-iteadmin.mapm">
                                <a class="nav-link media @active('admin.route-groups.*')" data-bs-toggle="pill" href="{{ route('admin.route-groups.index') }}">Route-Gruppen</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link media @active('admin.routes.*')" data-bs-toggle="pill" href="{{ route('admin.routes.index') }}">Routen</a>
                            </li>
                            @if($isNotMobile)
                                <li class="nav-item">
                                    <a class="ms-3 btn btn-outline-primary @active('admin.routes.create')" data-bs-toggle="pill" href="{{ route('admin.routes.create') }}"><i class="fa-regular fa-square-plus me-2"></i>Neue Route</a>
                                </li>
                            @endif
                        </ul>
                    </div>
                    <div class="float-end m-3">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-responsive-nav-link :href="route('logout')"
                               :active="true"
                               onclick="event.preventDefault();
                            this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-responsive-nav-link>
                        </form>
                    </div>
                </div>
            </nav>
        @endauth
        @yield('main')
    </div>
    @stack('inline-scripts')
</body>
</html>

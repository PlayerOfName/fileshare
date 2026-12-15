<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Файлообменник') — {{ config('app.name', 'Файлообменник') }}</title>

    {{-- Стили и скрипты Bootstrap, установленные Laravel UI --}}
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="bg-light">
<div id="app">
    <nav class="navbar navbar-expand-md navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('home') }}">📁 {{ config('app.name', 'Файлообменник') }}</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Меню">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home', 'uploads.index') ? 'active' : '' }}"
                           href="{{ route('home') }}">Каталог</a>
                    </li>
                    @auth
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('uploads.create') ? 'active' : '' }}"
                               href="{{ route('uploads.create') }}">Загрузить файл</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('uploads.my') ? 'active' : '' }}"
                               href="{{ route('uploads.my') }}">Мои файлы</a>
                        </li>
                    @endauth
                </ul>

                <ul class="navbar-nav ms-auto">
                    @guest
                        @if (Route::has('login'))
                            <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Вход</a></li>
                        @endif
                        @if (Route::has('register'))
                            <li class="nav-item"><a class="nav-link" href="{{ route('register') }}">Регистрация</a></li>
                        @endif
                    @else
                        <li class="nav-item dropdown">
                            <a id="userMenu" class="nav-link dropdown-toggle" href="#" role="button"
                               data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                {{ Auth::user()->name }}
                            </a>
                            <div class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                                <a class="dropdown-item" href="{{ route('uploads.my') }}">Мои файлы</a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="{{ route('logout') }}"
                                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    Выйти
                                </a>
                                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                    @csrf
                                </form>
                            </div>
                        </li>
                    @endguest
                    <li class="nav-item"><a class="nav-link" href="{{ url('/admin') }}">Админ-панель</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="py-4">
        <div class="container">
            @if (session('status'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Закрыть"></button>
                </div>
            @endif

            @auth
                @if (Auth::user()->is_blocked)
                    <div class="alert alert-danger">Ваш аккаунт заблокирован администратором: загрузка, комментарии и оценки недоступны.</div>
                @endif
            @endauth

            @yield('content')
        </div>
    </main>

    <footer class="py-3 border-top bg-white">
        <div class="container text-muted small">Файлообменник · учебный проект на Laravel</div>
    </footer>
</div>
</body>
</html>

@extends('layouts.app')

@section('title', 'Каталог файлов')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Каталог файлов</h1>
        @auth
            <a href="{{ route('uploads.create') }}" class="btn btn-primary">+ Загрузить файл</a>
        @endauth
    </div>

    {{-- Форма поиска и фильтрации (GET) --}}
    <form method="GET" action="{{ route('home') }}" class="card card-body mb-4">
        <div class="row g-2">
            <div class="col-md-5">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control"
                       placeholder="Поиск по названию и описанию">
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select">
                    <option value="">Все категории</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="sort" class="form-select">
                    <option value="new" @selected($sort === 'new')>Новые</option>
                    <option value="popular" @selected($sort === 'popular')>Популярные</option>
                    <option value="rating" @selected($sort === 'rating')>По рейтингу</option>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-outline-primary">Найти</button>
            </div>
        </div>
    </form>

    @if ($uploads->isEmpty())
        <div class="alert alert-info">Файлы не найдены.</div>
    @else
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
            @foreach ($uploads as $upload)
                <div class="col">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="badge bg-secondary text-uppercase">{{ $upload->extension ?: 'файл' }}</span>
                                <small class="text-muted">{{ $upload->human_size }}</small>
                            </div>
                            <h5 class="card-title">
                                <a href="{{ route('uploads.show', $upload) }}" class="text-decoration-none">{{ $upload->title }}</a>
                            </h5>
                            <p class="card-text text-muted small">{{ \Illuminate\Support\Str::limit($upload->description, 100) }}</p>
                        </div>
                        <div class="card-footer bg-white small text-muted d-flex justify-content-between">
                            <span>{{ $upload->category?->name ?? 'Без категории' }} · {{ $upload->user->name }}</span>
                            <span title="Рейтинг · скачивания · комментарии">
                                ★ {{ $upload->ratings_avg_value ? number_format($upload->ratings_avg_value, 1) : '—' }}
                                · ⬇ {{ $upload->downloads_count }}
                                · 💬 {{ $upload->comments_count }}
                            </span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">{{ $uploads->links() }}</div>
    @endif
@endsection

@extends('layouts.app')

@section('title', $upload->title)

@section('content')
    @php
    $badge = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$upload->status] ?? 'secondary';
@endphp

    <div class="row g-4">
        {{-- Карточка файла --}}
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <h1 class="h3">{{ $upload->title }}</h1>
                        @if (! $upload->isApproved())
                            <span class="badge bg-{{ $badge }}">{{ $upload->status_label }}</span>
                        @endif
                    </div>

                    @if ($upload->status === 'rejected' && $upload->moderation_comment)
                        <div class="alert alert-danger small">Причина отклонения: {{ $upload->moderation_comment }}</div>
                    @elseif ($upload->status === 'pending')
                        <div class="alert alert-warning small">Файл проверяется модератором. Пока его видите только вы.</div>
                    @endif

                    <p class="text-muted">{!! nl2br(e($upload->description ?: 'Описание отсутствует.')) !!}</p>

                    <table class="table table-sm mb-4">
                        <tr><th class="w-25">Имя файла</th><td>{{ $upload->original_name }}</td></tr>
                        <tr><th>Размер</th><td>{{ $upload->human_size }}</td></tr>
                        <tr><th>Тип</th><td>{{ $upload->mime_type }}</td></tr>
                        <tr><th>Категория</th><td>{{ $upload->category?->name ?? 'Без категории' }}</td></tr>
                        <tr><th>Автор</th><td>{{ $upload->user->name }}</td></tr>
                        <tr><th>Загружен</th><td>{{ $upload->created_at->format('d.m.Y H:i') }}</td></tr>
                        <tr><th>Скачиваний</th><td>{{ $upload->downloads_count }}</td></tr>
                    </table>

                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <a href="{{ route('uploads.download', $upload) }}" class="btn btn-success">⬇ Скачать</a>

                        <div class="input-group" style="max-width: 420px">
                            <input type="text" id="share-link" class="form-control" readonly value="{{ route('uploads.show', $upload) }}">
                            <button class="btn btn-outline-secondary" type="button"
                                    onclick="navigator.clipboard.writeText(document.getElementById('share-link').value); this.textContent='Скопировано'">
                                Копировать ссылку
                            </button>
                        </div>

                        @can('update', $upload)
                            <a href="{{ route('uploads.edit', $upload) }}" class="btn btn-outline-primary">Редактировать</a>
                        @endcan
                        @can('delete', $upload)
                            <form method="POST" action="{{ route('uploads.destroy', $upload) }}"
                                  onsubmit="return confirm('Удалить файл без возможности восстановления?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-outline-danger">Удалить</button>
                            </form>
                        @endcan
                    </div>
                </div>
            </div>

            {{-- Комментарии --}}
            <div class="card shadow-sm mt-4" id="comments">
                <div class="card-header fw-semibold">Комментарии ({{ $comments->count() }})</div>
                <div class="card-body">
                    @auth
                        @can('comment', $upload)
                            <form method="POST" action="{{ route('comments.store', $upload) }}" class="mb-4">
                                @csrf
                                <textarea name="body" rows="3" maxlength="1000" required
                                          class="form-control mb-2 @error('body') is-invalid @enderror"
                                          placeholder="Ваш комментарий">{{ old('body') }}</textarea>
                                @error('body')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                                <button class="btn btn-primary btn-sm">Отправить</button>
                            </form>
                        @endcan
                    @else
                        <p class="text-muted"><a href="{{ route('login') }}">Войдите</a>, чтобы оставить комментарий.</p>
                    @endauth

                    @forelse ($comments as $comment)
                        <div class="border-bottom pb-2 mb-3">
                            <div class="d-flex justify-content-between">
                                <strong>{{ $comment->user->name }}</strong>
                                <small class="text-muted">{{ $comment->created_at->format('d.m.Y H:i') }}</small>
                            </div>
                            <div>{!! nl2br(e($comment->body)) !!}</div>
                            @auth
                                @if (auth()->id() == $comment->user_id || auth()->id() == $upload->user_id)
                                    <form method="POST" action="{{ route('comments.destroy', $comment) }}" class="mt-1">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-link btn-sm text-danger p-0">удалить</button>
                                    </form>
                                @endif
                            @endauth
                        </div>
                    @empty
                        <p class="text-muted mb-0">Комментариев пока нет.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Рейтинг --}}
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">Оценка</div>
                <div class="card-body text-center">
                    <div class="display-6 text-warning">
                        ★ {{ $upload->ratings_avg_value ? number_format($upload->ratings_avg_value, 1) : '—' }}
                    </div>
                    <div class="text-muted small mb-3">оценок: {{ $upload->ratings_count }}</div>

                    @auth
                        @can('rate', $upload)
                            <form method="POST" action="{{ route('ratings.store', $upload) }}">
                                @csrf
                                <div class="btn-group mb-2" role="group" aria-label="Оценка">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <input type="radio" class="btn-check" name="value" id="rate{{ $i }}" value="{{ $i }}"
                                               @checked($myRating == $i) required>
                                        <label class="btn btn-outline-warning" for="rate{{ $i }}">{{ $i }}★</label>
                                    @endfor
                                </div>
                                <div>
                                    <button class="btn btn-warning btn-sm">{{ $myRating ? 'Изменить оценку' : 'Оценить' }}</button>
                                </div>
                                @error('value')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </form>
                        @elseif (auth()->id() == $upload->user_id)
                            <p class="text-muted small mb-0">Свой файл оценить нельзя.</p>
                        @endcan
                    @else
                        <p class="text-muted small mb-0"><a href="{{ route('login') }}">Войдите</a>, чтобы оценить файл.</p>
                    @endauth
                </div>
            </div>
        </div>
    </div>
@endsection

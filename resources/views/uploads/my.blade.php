@extends('layouts.app')

@section('title', 'Мои файлы')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Мои файлы</h1>
        <a href="{{ route('uploads.create') }}" class="btn btn-primary">+ Загрузить файл</a>
    </div>

    @if ($uploads->isEmpty())
        <div class="alert alert-info">Вы ещё не загрузили ни одного файла.</div>
    @else
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th>Название</th>
                        <th>Категория</th>
                        <th>Размер</th>
                        <th>Статус</th>
                        <th>Видимость</th>
                        <th class="text-center">⬇</th>
                        <th class="text-center">★</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($uploads as $upload)
                        @php
    $badge = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$upload->status] ?? 'secondary';
@endphp
                        <tr>
                            <td>
                                <a href="{{ route('uploads.show', $upload) }}">{{ $upload->title }}</a>
                                <div class="small text-muted">{{ $upload->original_name }}</div>
                            </td>
                            <td>{{ $upload->category?->name ?? '—' }}</td>
                            <td class="text-nowrap">{{ $upload->human_size }}</td>
                            <td>
                                <span class="badge bg-{{ $badge }}">{{ $upload->status_label }}</span>
                                @if ($upload->status === 'rejected' && $upload->moderation_comment)
                                    <div class="small text-danger">{{ $upload->moderation_comment }}</div>
                                @endif
                            </td>
                            <td>{{ $upload->is_public ? 'в каталоге' : 'по ссылке' }}</td>
                            <td class="text-center">{{ $upload->downloads_count }}</td>
                            <td class="text-center">{{ $upload->ratings_avg_value ? number_format($upload->ratings_avg_value, 1) : '—' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('uploads.edit', $upload) }}" class="btn btn-sm btn-outline-primary">Изменить</a>
                                <form method="POST" action="{{ route('uploads.destroy', $upload) }}" class="d-inline"
                                      onsubmit="return confirm('Удалить файл?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">{{ $uploads->links() }}</div>
    @endif
@endsection

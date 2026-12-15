@extends('layouts.app')

@section('title', 'Редактирование файла')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">Редактирование: {{ $upload->title }}</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('uploads.update', $upload) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        @include('uploads._form', ['upload' => $upload])
                        <button type="submit" class="btn btn-primary">Сохранить</button>
                        <a href="{{ route('uploads.show', $upload) }}" class="btn btn-link">Отмена</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

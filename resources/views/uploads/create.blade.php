@extends('layouts.app')

@section('title', 'Загрузка файла')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header fw-semibold">Загрузка файла</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('uploads.store') }}" enctype="multipart/form-data">
                        @csrf
                        @include('uploads._form')
                        <button type="submit" class="btn btn-primary">Загрузить</button>
                        <a href="{{ route('uploads.my') }}" class="btn btn-link">Отмена</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

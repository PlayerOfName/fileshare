{{-- Общая форма для загрузки и редактирования. Ожидает $categories и необязательный $upload --}}
@php
    $upload = $upload ?? null;
@endphp

<div class="mb-3">
    <label for="title" class="form-label">Название <span class="text-danger">*</span></label>
    <input type="text" id="title" name="title" maxlength="255" required
           value="{{ old('title', $upload?->title) }}"
           class="form-control @error('title') is-invalid @enderror">
    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="description" class="form-label">Описание</label>
    <textarea id="description" name="description" rows="4" maxlength="2000"
              class="form-control @error('description') is-invalid @enderror">{{ old('description', $upload?->description) }}</textarea>
    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="category_id" class="form-label">Категория</label>
    <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror">
        <option value="">— без категории —</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected(old('category_id', $upload?->category_id) == $category->id)>
                {{ $category->name }}
            </option>
        @endforeach
    </select>
    @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="file" class="form-label">
        Файл @if (! $upload)<span class="text-danger">*</span>@endif
    </label>
    <input type="file" id="file" name="file" @if (! $upload) required @endif
           class="form-control @error('file') is-invalid @enderror">
    <div class="form-text">
        До 20 МБ. Запрещены исполняемые файлы (.exe, .php, .bat и др.).
        @if ($upload)
            Текущий файл: <strong>{{ $upload->original_name }}</strong>. Новый файл заменит его и снова уйдёт на модерацию.
        @endif
    </div>
    @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="form-check mb-4">
    <input type="hidden" name="is_public" value="0">
    <input type="checkbox" id="is_public" name="is_public" value="1" class="form-check-input"
           @checked(old('is_public', $upload?->is_public ?? true))>
    <label for="is_public" class="form-check-label">Показывать в общем каталоге</label>
    <div class="form-text">Если снять галочку, файл будет доступен только по прямой ссылке.</div>
</div>

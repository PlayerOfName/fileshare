<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUploadRequest;
use App\Http\Requests\UpdateUploadRequest;
use App\Models\Category;
use App\Models\Upload;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Контроллер ресурса «Файлы» (php artisan make:controller UploadController --resource --model=Upload)
 */
class UploadController extends Controller
{
    /** Каталог файлов: поиск, фильтр по категории, сортировка */
    public function index(Request $request)
    {
        $sort = $request->query('sort', 'new');

        $uploads = Upload::published()
            ->with(['user', 'category'])
            ->withAvg('ratings', 'value')
            ->withCount('comments')
            ->when($request->query('q'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($request->query('category'), function ($query, $slug) {
                $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
            });

        match ($sort) {
            'popular' => $uploads->orderByDesc('downloads_count'),
            'rating' => $uploads->orderByDesc('ratings_avg_value'),
            default => $uploads->latest(),
        };

        return view('uploads.index', [
            'uploads' => $uploads->paginate(12)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
            'sort' => $sort,
        ]);
    }

    /** «Мои файлы» — все файлы пользователя с любым статусом */
    public function my(Request $request)
    {
        $uploads = $request->user()->uploads()
            ->with('category')
            ->withAvg('ratings', 'value')
            ->latest()
            ->paginate(15);

        return view('uploads.my', compact('uploads'));
    }

    public function create()
    {
        $this->authorize('create', Upload::class);

        return view('uploads.create', [
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(StoreUploadRequest $request)
    {
        $data = $request->safe()->only(['title', 'description', 'category_id']);
        $data['is_public'] = $request->boolean('is_public');

        $upload = $request->user()->uploads()->create(
            $data + $this->fileAttributes($request->file('file'))
        );

        return redirect()->route('uploads.show', $upload)
            ->with('status', 'Файл загружен и отправлен на модерацию.');
    }

    public function show(Upload $upload)
    {
        $this->authorize('view', $upload);

        $upload->load(['user', 'category'])
            ->loadAvg('ratings', 'value')
            ->loadCount('ratings');

        $comments = $upload->comments()
            ->where('is_approved', true)
            ->with('user')
            ->latest()
            ->get();

        $myRating = auth()->check()
            ? $upload->ratings()->where('user_id', auth()->id())->value('value')
            : null;

        return view('uploads.show', compact('upload', 'comments', 'myRating'));
    }

    public function edit(Upload $upload)
    {
        $this->authorize('update', $upload);

        return view('uploads.edit', [
            'upload' => $upload,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateUploadRequest $request, Upload $upload)
    {
        $data = $request->safe()->only(['title', 'description', 'category_id']);
        $data['is_public'] = $request->boolean('is_public');

        // Заменили файл — удаляем старый и снова отправляем на модерацию
        if ($request->hasFile('file')) {
            $oldPath = $upload->path;
            $data += $this->fileAttributes($request->file('file'));
        }

        $upload->update($data);
        if (isset($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()->route('uploads.show', $upload)->with('status', 'Изменения сохранены.');
    }

    public function destroy(Upload $upload)
    {
        $this->authorize('delete', $upload);

        $upload->delete(); // файл с диска удаляется в событии модели

        return redirect()->route('uploads.my')->with('status', 'Файл удалён.');
    }

    /** Скачивание: счётчик + запись в журнал */
    public function download(Request $request, Upload $upload)
    {
        $this->authorize('download', $upload);

        abort_unless(Storage::disk('local')->exists($upload->path), 404, 'Файл не найден в хранилище');

        // Скачивания владельцем не считаем
        if ($request->user()?->id != $upload->user_id) {
            $upload->increment('downloads_count');
            $upload->downloads()->create([
                'user_id' => $request->user()?->id,
                'ip' => $request->ip(),
            ]);
        }

        return Storage::disk('local')->download($upload->path, $upload->original_name);
    }

    /** Сохраняет файл на диск и возвращает поля для таблицы uploads */
    private function fileAttributes(UploadedFile $file): array
    {
        return [
            'path' => $file->store('uploads', 'local'),
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'extension' => strtolower($file->getClientOriginalExtension()),
            'size' => $file->getSize(),
            'status' => Upload::STATUS_PENDING,
            'moderation_comment' => null,
        ];
    }
}

<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StoreUploadRequest extends FormRequest
{
    /** Расширения, которые запрещено загружать */
    public const FORBIDDEN_EXTENSIONS = ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'js', 'msi', 'com'];

    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Upload::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'is_public' => ['nullable', 'boolean'],
            'file' => ['required', 'file', 'max:20480', self::extensionRule()], // до 20 МБ
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'название',
            'description' => 'описание',
            'category_id' => 'категория',
            'file' => 'файл',
        ];
    }

    public function messages(): array
    {
        return [
            'file.max' => 'Размер файла не должен превышать 20 МБ.',
            'file.required' => 'Выберите файл для загрузки.',
        ];
    }

    public static function extensionRule(): Closure
    {
        return function (string $attribute, $value, Closure $fail) {
            if (! $value instanceof UploadedFile) {
                return;
            }
            $ext = strtolower($value->getClientOriginalExtension());
            if (in_array($ext, self::FORBIDDEN_EXTENSIONS, true)) {
                $fail("Файлы с расширением .{$ext} загружать запрещено.");
            }
        };
    }
}

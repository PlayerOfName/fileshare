<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('upload'));
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'is_public' => ['nullable', 'boolean'],
            // при редактировании файл можно заменить (необязательно)
            'file' => ['nullable', 'file', 'max:20480', StoreUploadRequest::extensionRule()],
        ];
    }

    public function attributes(): array
    {
        return (new StoreUploadRequest())->attributes();
    }

    public function messages(): array
    {
        return [
            'file.max' => 'Размер файла не должен превышать 20 МБ.',
        ];
    }
}

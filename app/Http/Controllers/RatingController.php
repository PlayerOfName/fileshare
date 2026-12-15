<?php

namespace App\Http\Controllers;

use App\Models\Upload;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    /** Поставить или изменить оценку 1–5 */
    public function store(Request $request, Upload $upload)
    {
        $this->authorize('rate', $upload);

        $data = $request->validate(
            ['value' => ['required', 'integer', 'between:1,5']],
            [],
            ['value' => 'оценка']
        );

        $upload->ratings()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['value' => $data['value']]
        );

        return back()->with('status', 'Спасибо за оценку!');
    }
}

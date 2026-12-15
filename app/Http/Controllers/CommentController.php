<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Upload;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Upload $upload)
    {
        $this->authorize('comment', $upload);

        $data = $request->validate(
            ['body' => ['required', 'string', 'min:2', 'max:1000']],
            [],
            ['body' => 'комментарий']
        );

        $upload->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return redirect()->to(route('uploads.show', $upload) . '#comments')
            ->with('status', 'Комментарий добавлен.');
    }

    /** Удалить можно свой комментарий или любой комментарий к своему файлу */
    public function destroy(Request $request, Comment $comment)
    {
        $userId = $request->user()->id;
        abort_unless($comment->user_id == $userId || $comment->upload->user_id == $userId, 403);

        $upload = $comment->upload;
        $comment->delete();

        return redirect()->to(route('uploads.show', $upload) . '#comments')
            ->with('status', 'Комментарий удалён.');
    }
}

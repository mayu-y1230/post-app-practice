<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Reply;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReplyController extends Controller
{
    public function store(Request $request, Post $post)
    {
        // ブラウザは送信時に改行を \r\n（2字）にするので、数え方を改行1字に合わせる
        if (is_string($request->input('content'))) {
            $request->merge(['content' => str_replace("\r\n", "\n", $request->input('content'))]);
        }

        $validator = Validator::make($request->all(), [
            'content' => 'required|string|max:140',
        ], [
            'content.required' => '本文を入力してください。',
            'content.max' => '本文は140文字以内で入力してください。',
        ]);

        if ($validator->fails()) {
            return redirect()->route('posts.show', $post)
                ->withErrors($validator)
                ->withInput();
        }

        $post->replies()->create([
            'user_id' => $request->user()->id,
            'content' => $validator->validated()['content'],
        ]);

        return redirect()->route('posts.show', $post);
    }

    public function destroy(Reply $reply)
    {
        $this->authorize('delete', $reply);

        $reply->delete();

        return redirect()->route('posts.show', $reply->post_id);
    }
}

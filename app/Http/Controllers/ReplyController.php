<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesContent;
use App\Models\Post;
use App\Models\Reply;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReplyController extends Controller
{
    use ValidatesContent;

    public function store(Request $request, Post $post)
    {
        $this->normalizeContent($request);

        $validator = Validator::make($request->all(), $this->contentRules(), $this->contentMessages());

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

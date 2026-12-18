<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * ポストとリプライで共通の「本文」のルール（140字まで・改行は1字と数える）。
 * 上限やメッセージを変えるときは、ここだけを直す。
 */
trait ValidatesContent
{
    /**
     * ブラウザは送信時に改行を \r\n（2字）にするので、画面の文字数（改行1字）と合わせる。
     * 入力チェックの前に呼ぶ。
     */
    protected function normalizeContent(Request $request): void
    {
        if (is_string($request->input('content'))) {
            $request->merge(['content' => str_replace("\r\n", "\n", $request->input('content'))]);
        }
    }

    protected function contentRules(): array
    {
        return ['content' => 'required|string|max:140'];
    }

    protected function contentMessages(): array
    {
        return [
            'content.required' => '本文を入力してください。',
            'content.max' => '本文は140文字以内で入力してください。',
        ];
    }
}

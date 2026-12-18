<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Reply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReplyTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    private User $other;

    private Category $category;

    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::factory()->create(['name' => 'ポストの人']);
        $this->other = User::factory()->create(['name' => 'ほかの人']);
        $this->category = Category::create(['name' => '雑記']);
        $this->post = $this->makePost('ポストの本文');
    }

    private function makePost(string $content): Post
    {
        return Post::create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'title' => 'タイトル',
            'content' => $content,
        ]);
    }

    private function makeReply(User $user, string $content, ?Post $post = null, $createdAt = null): Reply
    {
        $reply = Reply::create([
            'post_id' => ($post ?? $this->post)->id,
            'user_id' => $user->id,
            'content' => $content,
        ]);

        if ($createdAt) {
            $reply->forceFill(['created_at' => $createdAt])->save();
        }

        return $reply;
    }

    private function send(string $content, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->other)
            ->from(route('posts.show', $this->post))
            ->post(route('replies.store', $this->post), ['content' => $content]);
    }

    // --- 見る ---

    public function test_詳細画面にポストとリプライが出る(): void
    {
        $this->makeReply($this->other, 'リプライの本文');

        $this->actingAs($this->author)
            ->get(route('posts.show', $this->post))
            ->assertOk()
            ->assertSee('ポストの本文')
            ->assertSee('リプライの本文');
    }

    public function test_リプライは古い順に並ぶ(): void
    {
        $this->makeReply($this->other, '新しいリプライ', null, now()->subHour());
        $this->makeReply($this->other, '古いリプライ', null, now()->subHours(3));
        $this->makeReply($this->author, '真ん中のリプライ', null, now()->subHours(2));

        $this->actingAs($this->author)
            ->get(route('posts.show', $this->post))
            ->assertSeeInOrder(['古いリプライ', '真ん中のリプライ', '新しいリプライ']);
    }

    public function test_リプライがないときは案内が出る(): void
    {
        $this->actingAs($this->author)
            ->get(route('posts.show', $this->post))
            ->assertOk()
            ->assertSee('まだリプライがありません。');
    }

    public function test_別のポストのリプライは出ない(): void
    {
        $another = $this->makePost('別のポストの本文');
        $this->makeReply($this->other, '別のポストへのリプライ', $another);
        $this->makeReply($this->other, 'このポストへのリプライ');

        $this->actingAs($this->author)
            ->get(route('posts.show', $this->post))
            ->assertSee('このポストへのリプライ')
            ->assertDontSee('別のポストへのリプライ');
    }

    public function test_ログインしていないと詳細画面も送信もログイン画面へ移る(): void
    {
        $this->get(route('posts.show', $this->post))->assertRedirect('/login');

        $this->post(route('replies.store', $this->post), ['content' => 'こんにちは'])
            ->assertRedirect('/login');

        $this->assertDatabaseCount('replies', 0);
    }

    public function test_存在しないポストは404(): void
    {
        $this->actingAs($this->author)->get('/posts/999999')->assertNotFound();
        $this->actingAs($this->author)
            ->post('/posts/999999/replies', ['content' => 'こんにちは'])
            ->assertNotFound();
    }

    // --- 送る ---

    public function test_本文を入れて送ると一覧に増える(): void
    {
        $this->send('はじめてのリプライ')
            ->assertRedirect(route('posts.show', $this->post));

        $this->assertDatabaseCount('replies', 1);
        $this->assertDatabaseHas('replies', [
            'post_id' => $this->post->id,
            'user_id' => $this->other->id,
            'content' => 'はじめてのリプライ',
        ]);

        $this->actingAs($this->other)
            ->get(route('posts.show', $this->post))
            ->assertSee('はじめてのリプライ');
    }

    public function test_本文が空のときは日本語のエラーが出て増えない(): void
    {
        $this->send('')
            ->assertRedirect(route('posts.show', $this->post))
            ->assertSessionHasErrors(['content' => '本文を入力してください。']);

        $this->assertDatabaseCount('replies', 0);

        $this->actingAs($this->other)
            ->get(route('posts.show', $this->post))
            ->assertSee('本文を入力してください。');
    }

    public function test_141字の本文は日本語のエラーが出て増えない(): void
    {
        $this->send(str_repeat('あ', 141))
            ->assertRedirect(route('posts.show', $this->post))
            ->assertSessionHasErrors(['content' => '本文は140文字以内で入力してください。']);

        $this->assertDatabaseCount('replies', 0);
    }

    public function test_140字ちょうどの本文は保存される(): void
    {
        $content = str_repeat('あ', 140);

        $this->send($content)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('replies', ['content' => $content]);
    }

    public function test_改行を含む140字は通り_改行は1字として数える(): void
    {
        // ブラウザは改行を \r\n で送る。2字と数えると 141 字になって弾かれてしまう
        $content = str_repeat('あ', 69)."\r\n".str_repeat('い', 70);

        $this->send($content)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('replies', [
            'content' => str_repeat('あ', 69)."\n".str_repeat('い', 70),
        ]);
    }

    public function test_エラーで戻ったときは入力した本文が残る(): void
    {
        $content = str_repeat('あ', 141);

        $this->send($content);

        $this->actingAs($this->other)
            ->get(route('posts.show', $this->post))
            ->assertSee($content);
    }

    // --- 消す ---

    public function test_自分のリプライは消せる(): void
    {
        $reply = $this->makeReply($this->other, '消すリプライ');

        $this->actingAs($this->other)
            ->delete(route('replies.destroy', $reply))
            ->assertRedirect(route('posts.show', $this->post));

        $this->assertDatabaseMissing('replies', ['id' => $reply->id]);
    }

    public function test_他人のリプライは消せない(): void
    {
        $reply = $this->makeReply($this->other, '消されないリプライ');

        // ポストの持ち主であっても、リプライを書いた本人でなければ消せない
        $this->actingAs($this->author)
            ->delete(route('replies.destroy', $reply))
            ->assertForbidden();

        $this->assertDatabaseHas('replies', ['id' => $reply->id]);
    }

    public function test_削除ボタンは自分のリプライにだけ出る(): void
    {
        $mine = $this->makeReply($this->other, '自分のリプライ');
        $theirs = $this->makeReply($this->author, '他人のリプライ');

        $this->actingAs($this->other)
            ->get(route('posts.show', $this->post))
            ->assertSee(route('replies.destroy', $mine), false)
            ->assertDontSee(route('replies.destroy', $theirs), false);
    }

    public function test_ログインしていないとリプライは消せない(): void
    {
        $reply = $this->makeReply($this->other, 'リプライ');

        $this->delete(route('replies.destroy', $reply))->assertRedirect('/login');

        $this->assertDatabaseHas('replies', ['id' => $reply->id]);
    }

    // --- つながり（cascade） ---

    public function test_ポストを消すとそのリプライも消える(): void
    {
        $another = $this->makePost('別のポストの本文');
        $this->makeReply($this->other, 'このポストのリプライ');
        $this->makeReply($this->author, 'このポストのリプライ2');
        $kept = $this->makeReply($this->other, '別のポストのリプライ', $another);

        $this->actingAs($this->author)
            ->delete(route('posts.destroy', $this->post))
            ->assertRedirect(route('posts.index'));

        $this->assertDatabaseCount('replies', 1);
        $this->assertDatabaseHas('replies', ['id' => $kept->id]);
    }

    public function test_ユーザーを消すとそのユーザーのリプライも消える(): void
    {
        $mine = $this->makeReply($this->other, 'ほかの人のリプライ');
        $kept = $this->makeReply($this->author, 'ポストの人のリプライ');

        $this->other->delete();

        $this->assertDatabaseMissing('replies', ['id' => $mine->id]);
        $this->assertDatabaseHas('replies', ['id' => $kept->id]);
    }

    // --- 今までの動きが変わっていない ---

    public function test_タイムラインは今までどおり出て_詳細への入り口がある(): void
    {
        $this->actingAs($this->other)
            ->get(route('posts.index'))
            ->assertOk()
            ->assertSee('ポストの本文')
            ->assertSee(route('posts.show', $this->post), false)
            ->assertDontSee(route('posts.edit', $this->post), false)
            ->assertDontSee('削除');

        $this->actingAs($this->author)
            ->get(route('posts.index'))
            ->assertSee(route('posts.edit', $this->post), false)
            ->assertSee('削除');
    }

    public function test_ポストの編集と削除は今までどおり動く(): void
    {
        $this->actingAs($this->author)
            ->put(route('posts.update', $this->post), [
                'title' => '新しいタイトル',
                'category_id' => $this->category->id,
                'content' => '新しい本文',
            ])
            ->assertRedirect(route('posts.index'));

        $this->assertDatabaseHas('posts', ['id' => $this->post->id, 'title' => '新しいタイトル']);

        $this->actingAs($this->author)
            ->delete(route('posts.destroy', $this->post))
            ->assertRedirect(route('posts.index'));

        $this->assertDatabaseMissing('posts', ['id' => $this->post->id]);
    }
}

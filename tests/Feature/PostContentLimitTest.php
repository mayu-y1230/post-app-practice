<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostContentLimitTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Category $category;

    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->category = Category::create(['name' => '雑記']);
        $this->post = Post::create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'title' => '元のタイトル',
            'content' => '元の本文',
        ]);
    }

    private function update(string $content, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->user)
            ->from(route('posts.edit', $this->post))
            ->put(route('posts.update', $this->post), [
                'title' => '新しいタイトル',
                'category_id' => $this->category->id,
                'content' => $content,
            ]);
    }

    public function test_140字ちょうどの本文は更新できる(): void
    {
        $content = str_repeat('あ', 140);

        $this->update($content)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('posts.index'));

        $this->assertDatabaseHas('posts', ['id' => $this->post->id, 'content' => $content]);
    }

    public function test_141字の本文は日本語のエラーが出て保存されない(): void
    {
        $this->update(str_repeat('あ', 141))
            ->assertRedirect(route('posts.edit', $this->post))
            ->assertSessionHasErrors(['content' => '本文は140文字以内で入力してください。']);

        $this->assertDatabaseHas('posts', ['id' => $this->post->id, 'content' => '元の本文']);
    }

    public function test_本文が空のときも日本語のエラーが出る(): void
    {
        $this->update('')
            ->assertSessionHasErrors(['content' => '本文を入力してください。']);

        $this->assertDatabaseHas('posts', ['id' => $this->post->id, 'content' => '元の本文']);
    }

    public function test_改行を含む140字は通り_改行は1字として数える(): void
    {
        // ブラウザは改行を \r\n で送る。画面の数え方（改行1字）と同じ 140 字として扱う
        $sent = str_repeat('あ', 70)."\r\n".str_repeat('い', 69);

        $this->update($sent)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('posts', [
            'id' => $this->post->id,
            'content' => str_repeat('あ', 70)."\n".str_repeat('い', 69),
        ]);
    }

    public function test_編集画面に残り字数が出る(): void
    {
        // 元の本文は「元の本文」の4字なので、残りは 136 字
        $this->actingAs($this->user)
            ->get(route('posts.edit', $this->post))
            ->assertOk()
            ->assertSee('残り 136 字');
    }

    public function test_上限を超えて戻ってきた編集画面は赤い負の残り字数になる(): void
    {
        $this->update(str_repeat('あ', 143));

        $this->actingAs($this->user)
            ->withSession(['_old_input' => ['content' => str_repeat('あ', 143)]])
            ->get(route('posts.edit', $this->post))
            ->assertSee('残り -3 字')
            ->assertSee('counter over', false);
    }

    public function test_他人の投稿は更新できない(): void
    {
        $other = User::factory()->create();

        $this->update('書き換え', $other)->assertForbidden();

        $this->assertDatabaseHas('posts', ['id' => $this->post->id, 'content' => '元の本文']);
    }
}

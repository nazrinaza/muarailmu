<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\Role;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Models\Article;
use App\Models\User;
use App\Support\ArticleHtml;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ArticleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function article(array $override = []): Article
    {
        return Article::create($override + [
            'title' => 'Adab', 'slug' => 'adab', 'author' => 'Penulis', 'category' => 'Akhlak', 'status' => 'lulus', 'published_at' => now()->subHour(),
            'body' => [
                ['type' => 'teks', 'data' => ['html' => '<p onclick="x()">Isi <script>alert(1)</script></p>']],
                ['type' => 'dalil', 'data' => ['arabic' => 'بِسْمِ اللَّهِ', 'translation' => 'Dengan nama Allah', 'source' => 'Al-Fatihah, 1:1']],
            ],
            'references' => ['Kitab A'],
        ]);
    }

    private function as(Role $role): User
    {
        $user = User::create(['name' => $role->getLabel(), 'email' => uniqid().'@example.com', 'password' => 'x', 'role' => $role]);
        $this->actingAs($user);

        return $user;
    }

    public function test_only_approved_and_due_articles_are_public(): void
    {
        $this->article();
        $this->article(['slug' => 'draf', 'title' => 'Belum1', 'status' => 'draf']);
        $this->article(['slug' => 'semak', 'title' => 'Belum2', 'status' => 'semakan']);
        $this->article(['slug' => 'nanti', 'title' => 'Belum3', 'published_at' => now()->addDay()]);

        foreach (['/', '/artikel', '/artikel?kategori=Akhlak', '/artikel/feed.xml', '/sitemap.xml'] as $url) {
            $this->get($url)->assertOk()->assertSee('dab')->assertDontSee('Belum')->assertDontSee('/artikel/nanti');
        }
        foreach (['draf', 'semak', 'nanti'] as $slug) {
            $this->get("/artikel/{$slug}")->assertNotFound();
        }
        foreach (['/artikel/feed.xml', '/sitemap.xml'] as $url) {
            $this->assertNotFalse(simplexml_load_string($this->get($url)->getContent()), $url);
        }

        $this->travel(2)->days();
        $this->get('/artikel/nanti')->assertOk();
        $this->as(Role::Penyelaras);
        $this->get('/artikel/draf')->assertNotFound();
        $this->as(Role::Editor);
        $this->get('/artikel/draf')->assertOk()->assertSee('Pratonton');
    }

    public function test_article_body_is_cleaned(): void
    {
        $this->article();
        $this->get('/artikel/adab')->assertOk()->assertSee('dir="rtl"', false)->assertSee('Al-Fatihah, 1:1')->assertSee('Kitab A')
            ->assertDontSee('onclick', false)->assertDontSee('alert(1)', false);

        $dirty = '<p style="position:fixed" class="x">A</p><a href="javascript:alert(1)">b</a><img src=x onerror=alert(1)><iframe src="//x"></iframe><h2>T</h2>';
        $clean = ArticleHtml::clean($dirty);
        $this->assertStringContainsString('<h2>T</h2>', $clean);
        $this->assertDoesNotMatchRegularExpression('/style|class|javascript|img|iframe|onerror/', $clean);
    }

    public function test_quotation_needs_a_source_and_writer_cannot_publish_alone(): void
    {
        $writer = $this->as(Role::Editor);
        $block = fn (?string $source) => [['type' => 'dalil', 'data' => ['arabic' => 'بِسْمِ اللَّهِ', 'translation' => null, 'source' => $source]]];
        $form = Livewire::test(CreateArticle::class)->fillForm(['title' => 'Baharu', 'slug' => 'baharu', 'author' => 'P', 'body' => $block(null)]);
        $form->call('create')->assertHasFormErrors();
        $this->assertSame(0, Article::count());

        Livewire::test(CreateArticle::class)->fillForm(['title' => 'Baharu', 'slug' => 'baharu', 'author' => 'P', 'body' => $block('1:1')])->call('create')->assertHasNoFormErrors();
        $article = Article::sole();
        $this->assertSame([ArticleStatus::Draf, $writer->id], [$article->status, $article->created_by]);

        Livewire::test(EditArticle::class, ['record' => $article->id])->assertActionHidden('approve')->callAction('submit');
        $this->assertSame(ArticleStatus::Semakan, $article->fresh()->status);
        Livewire::test(EditArticle::class, ['record' => $article->id])->assertActionHidden('approve');

        $reviewer = $this->as(Role::Editor);
        Livewire::test(ListArticles::class)->callTableAction('sendBack', $article, ['review_note' => 'Betulkan baris']);
        $this->assertSame([ArticleStatus::Draf, 'Betulkan baris'], [$article->fresh()->status, $article->fresh()->review_note]);

        $article->update(['status' => 'semakan']);
        Livewire::test(ListArticles::class)->callTableAction('approve', $article->fresh(), ['published_at' => null]);
        $this->assertSame([ArticleStatus::Lulus, $reviewer->id], [$article->fresh()->status, $article->fresh()->reviewer_id]);
        $this->get('/artikel/baharu')->assertOk()->assertDontSee('Pratonton staf');
        $this->get("/admin/articles/{$article->id}/edit")->assertForbidden(); // tarik balik dahulu untuk menyunting
        $this->get('/admin/articles')->assertOk();
    }

    public function test_owner_can_publish_directly_and_schedule(): void
    {
        $this->as(Role::Pemilik);
        $article = $this->article(['status' => 'draf', 'published_at' => null]);
        Livewire::test(EditArticle::class, ['record' => $article->id])->callAction('approve', ['published_at' => now()->addWeek()->format('Y-m-d H:i')]);
        $this->assertFalse($article->fresh()->isPublished());
        $this->travel(8)->days();
        $this->assertTrue($article->fresh()->isPublished());
    }

    public function test_editor_accepts_edits_inside_nested_lists(): void
    {
        $this->as(Role::Pemilik);
        $article = $this->article(['body' => [['type' => 'teks', 'data' => ['html' => '<ul><li><p>A</p><ul><li><p>B</p></li></ul></li></ul>']]]]);
        $page = Livewire::test(EditArticle::class, ['record' => $article->id]);
        $key = array_key_first($page->get('data.body'));
        $page->set("data.body.{$key}.data.html.content.0.content.0.content.1.content.0.content.0.content.0.text", 'Diubah')->call('save')->assertHasNoFormErrors();
        $this->assertStringContainsString('Diubah', $article->fresh()->body[0]['data']['html']);
        $this->get('/artikel/adab')->assertSee('Diubah');
    }
}

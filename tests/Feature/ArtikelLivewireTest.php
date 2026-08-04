<?php

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

// ── Form: buat ──────────────────────────────────────────────────────────────

test('artikel dapat dibuat dan slug dibuat otomatis dari judul', function () {
    Livewire::actingAs($this->admin)
        ->test('admin.articles.form')
        ->set('title', 'Anggaran Bulanan untuk Pemula')
        ->set('content', '<p>Isi artikel.</p>')
        ->set('status', 'published')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.artikel.index'))
        ->assertSessionHas('status', 'Artikel disimpan.');

    $this->assertDatabaseHas('articles', [
        'title' => 'Anggaran Bulanan untuk Pemula',
        'slug' => 'anggaran-bulanan-untuk-pemula',
        'status' => 'published',
        'user_id' => $this->admin->id,
    ]);
});

test('slug mengikuti judul secara langsung saat belum disentuh', function () {
    Livewire::actingAs($this->admin)
        ->test('admin.articles.form')
        ->set('title', 'Pasar Modal 101')
        ->assertSet('slug', 'pasar-modal-101');
});

test('slug manual tidak ditimba oleh perubahan judul', function () {
    Livewire::actingAs($this->admin)
        ->test('admin.articles.form')
        ->set('slug', 'kode-kustom')
        ->set('title', 'Investasi')
        ->assertSet('slug', 'kode-kustom');
});

test('judul wajib diisi', function () {
    Livewire::actingAs($this->admin)
        ->test('admin.articles.form')
        ->set('title', '')
        ->set('content', '<p>Isi.</p>')
        ->call('save')
        ->assertHasErrors(['title' => 'required']);
});

test('konten wajib diisi', function () {
    Livewire::actingAs($this->admin)
        ->test('admin.articles.form')
        ->set('title', 'Judul')
        ->set('content', '')
        ->call('save')
        ->assertHasErrors(['content' => 'required']);
});

test('slug harus unik', function () {
    Article::factory()->create(['slug' => 'sudah-ada']);

    Livewire::actingAs($this->admin)
        ->test('admin.articles.form')
        ->set('title', 'Judul Baru')
        ->set('content', '<p>Isi.</p>')
        ->set('slug', 'sudah-ada')
        ->call('save')
        ->assertHasErrors(['slug' => 'unique']);
});

test('kategori dapat dipilih saat membuat', function () {
    $category = Category::factory()->create();

    Livewire::actingAs($this->admin)
        ->test('admin.articles.form')
        ->set('title', 'Judul')
        ->set('content', '<p>Isi.</p>')
        ->set('categoryId', $category->id)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('articles', [
        'title' => 'Judul',
        'category_id' => $category->id,
    ]);
});

test('thumbnail dapat diunggah saat membuat', function () {
    Storage::fake('public');
    $file = UploadedFile::fake()->image('thumb.jpg', 200, 120);

    Livewire::actingAs($this->admin)
        ->test('admin.articles.form')
        ->set('title', 'Judul')
        ->set('content', '<p>Isi.</p>')
        ->set('thumbnailFile', $file)
        ->call('save')
        ->assertHasNoErrors();

    $article = Article::first();
    expect($article->thumbnail)->toStartWith('thumbnails/');
    Storage::disk('public')->assertExists($article->thumbnail);
});

test('thumbnail melebihi 2 MB ditolak', function () {
    Storage::fake('public');
    $file = UploadedFile::fake()->image('besar.jpg')->size(3000); // ~3 MB

    Livewire::actingAs($this->admin)
        ->test('admin.articles.form')
        ->set('title', 'Judul')
        ->set('content', '<p>Isi.</p>')
        ->set('thumbnailFile', $file)
        ->call('save')
        ->assertHasErrors(['thumbnailFile' => 'max']);
});

// ── Konten: sisipkan gambar ──────────────────────────────────────────────────

test('gambar di dalam konten dapat diunggah dan disisipkan', function () {
    Storage::fake('public');
    $file = UploadedFile::fake()->image('konten.jpg', 400, 300);

    Livewire::actingAs($this->admin)
        ->test('admin.articles.form')
        ->set('contentImage', $file)
        ->assertHasNoErrors()
        ->assertDispatched('content-image-inserted');

    expect(Storage::disk('public')->files('content-images'))->not->toBeEmpty();
});

test('gambar konten melebihi 5 MB ditolak', function () {
    Storage::fake('public');
    $file = UploadedFile::fake()->image('besar.jpg')->size(6000); // ~6 MB

    Livewire::actingAs($this->admin)
        ->test('admin.articles.form')
        ->set('contentImage', $file)
        ->assertHasErrors(['contentImage' => 'max'])
        ->assertNotDispatched('content-image-inserted');
});

// ── Form: edit ──────────────────────────────────────────────────────────────

test('artikel dapat diperbarui dan slug tetap', function () {
    $article = Article::factory()->create([
        'title' => 'Anggaran',
        'slug' => 'anggaran',
        'content' => '<p>Lama.</p>',
    ]);

    Livewire::actingAs($this->admin)
        ->test('admin.articles.form', ['article' => $article])
        ->assertSet('title', 'Anggaran')
        ->assertSet('slug', 'anggaran')
        ->set('title', 'Anggaran Rumah')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.artikel.index'))
        ->assertSessionHas('status', 'Artikel diperbarui.');

    $this->assertDatabaseHas('articles', [
        'id' => $article->id,
        'title' => 'Anggaran Rumah',
        'slug' => 'anggaran',
    ]);
});

test('slug unik mengabaikan artikel yang sedang disunting', function () {
    $article = Article::factory()->create(['slug' => 'investasi']);

    Livewire::actingAs($this->admin)
        ->test('admin.articles.form', ['article' => $article])
        ->set('title', $article->title)
        ->call('save')
        ->assertHasNoErrors();
});

// ── Index ───────────────────────────────────────────────────────────────────

test('index menampilkan daftar artikel', function () {
    Article::factory()->create(['title' => 'Judul Satu']);
    Article::factory()->create(['title' => 'Judul Dua']);

    Livewire::actingAs($this->admin)
        ->test('admin.articles.index')
        ->assertSee('Judul Satu')
        ->assertSee('Judul Dua');
});

test('cari memfilter daftar artikel', function () {
    Article::factory()->create(['title' => 'Anggaran Bulanan']);
    Article::factory()->create(['title' => 'Pasar Modal']);

    Livewire::actingAs($this->admin)
        ->test('admin.articles.index')
        ->set('cari', 'pasar')
        ->assertSee('Pasar Modal')
        ->assertDontSee('Anggaran Bulanan');
});

test('hapus menghapus artikel', function () {
    $article = Article::factory()->create(['title' => 'Akan Dihapus']);

    Livewire::actingAs($this->admin)
        ->test('admin.articles.index')
        ->call('delete', $article->id)
        ->assertDontSee('Akan Dihapus');

    $this->assertDatabaseMissing('articles', ['id' => $article->id]);
});

// ── Route ───────────────────────────────────────────────────────────────────

test('admin dapat membuka halaman artikel', function () {
    $article = Article::factory()->create();

    $this->actingAs($this->admin)->get(route('admin.artikel.index'))->assertOk()->assertSee('Artikel');
    $this->actingAs($this->admin)->get(route('admin.artikel.create'))->assertOk()->assertSee('Tulis artikel');
    $this->actingAs($this->admin)->get(route('admin.artikel.edit', $article))->assertOk()->assertSee('Edit artikel');
});

test('penulis tidak dapat mengakses halaman artikel admin', function () {
    $author = User::factory()->create(['role' => 'author']);

    $this->actingAs($author)->get(route('admin.artikel.index'))->assertForbidden();
});

test('tamu diarahkan ke halaman login', function () {
    $this->get(route('admin.artikel.index'))->assertRedirect(route('login'));
});
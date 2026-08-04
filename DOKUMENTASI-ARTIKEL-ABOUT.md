# Bikin Fitur Artikel & About (Langkah + Kode Siap Salin)

Hanya dua fitur: **Artikel** dan **About**. Tiap bagian: *buat file di mana* → *kodenya*. Tinggal salin.

> Versi: PHP 8.4, Laravel 13, Livewire v4. Livewire sudah terpasang (`livewire/livewire` di `composer.json`).

---

## Persiapan (sekali) (ini sudah dilakukan)

```bash
composer install
npm install
cp .env.example .env && php artisan key:generate
php artisan migrate
npm run dev        # jalan di terminal lain
php artisan serve
```

---

# BAGIAN 1 — ARTIKEL

Artikel punya dua sisi:
- **Publik** (dilihat pembaca) → pakai Controller biasa.
- **Admin** (kelola) → pakai **Livewire**.

Urutan bikin: **Migrasi → Model → Rute → Controller publik → Tampilan publik → Layout → Komponen Livewire admin**.

## 1.1 Migrasi (sudah dilakukan)

Buat:
```bash
php artisan make:migration create_articles_table
php artisan make:migration create_categories_table
```
Isi `database/migrations/..._create_categories_table.php`:
```php
Schema::create('categories', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('slug')->unique();
});
```
Isi `database/migrations/..._create_articles_table.php`:
```php
Schema::create('articles', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
    $table->string('title');
    $table->string('slug')->unique();
    $table->longText('content');
    $table->string('thumbnail')->nullable();
    $table->enum('status', ['draft', 'published'])->default('draft');
    $table->timestamps();
});
```
Jalanin:
```bash
php artisan migrate
```

## 1.2 Model (sudah dilakukan)

```bash
php artisan make:model Category
php artisan make:model Article
```

`app/Models/Category.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug'])]
class Category extends Model
{
    public $timestamps = false;

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
```

`app/Models/Article.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['title', 'slug', 'content', 'thumbnail', 'category_id', 'user_id', 'status'])]
class Article extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function getExcerptAttribute(): string
    {
        return Str::limit(strip_tags($this->content), 160);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        if (! $this->thumbnail) {
            return null;
        }

        return str_starts_with($this->thumbnail, 'http')
            ? $this->thumbnail
            : asset('storage/'.$this->thumbnail);
    }
}
```

## 1.3 Rute

`routes/web.php` (bagian publik):
```php
use App\Http\Controllers\ArticleController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ArticleController::class, 'index'])->name('home');
Route::get('/artikel', [ArticleController::class, 'archive'])->name('artikel.index');
Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('artikel.show');
Route::get('/kategori/{slug}', [ArticleController::class, 'category'])->name('kategori.show');
```

`routes/web.php` (bagian admin — **Livewire**):
```php
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::livewire('artikel', 'admin.articles.index')->name('artikel.index');
    Route::livewire('artikel/create', 'admin.articles.create')->name('artikel.create');
    Route::livewire('artikel/{article}/edit', 'admin.articles.edit')->name('artikel.edit');
});
```
> `Route::livewire(...)` = halaman penuh langsung jadi komponen Livewire (tanpa Controller).

## 1.4 Controller publik 

```bash
php artisan make:controller ArticleController
```

`app/Http/Controllers/ArticleController.php`:
```php
<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));

        $query = Article::with(['category', 'user'])->published()->latest();

        if ($cari !== '') {
            $query->where('title', 'like', "%{$cari}%");
        }

        $latest = $query->paginate(8)->withQueryString();

        $categories = Category::withCount(['articles' => fn ($q) => $q->published()])
            ->orderByDesc('articles_count')->get();

        $totals = [
            'articles' => Article::published()->count(),
            'penulis' => User::where('role', 'author')->count(),
            'rubrik' => $categories->count(),
        ];

        return view('editorial.index', compact('latest', 'categories', 'totals', 'cari'));
    }

    public function show(string $slug): View
    {
        $article = Article::with(['category', 'user'])->published()
            ->where('slug', $slug)->firstOrFail();

        $related = Article::with(['category', 'user'])->published()
            ->where('category_id', $article->category_id)
            ->where('id', '!=', $article->id)->latest()->take(4)->get();

        return view('editorial.show', compact('article', 'related'));
    }

    public function category(string $slug): View
    {
        $category = Category::where('slug', $slug)->firstOrFail();

        $articles = Article::with(['category', 'user'])->published()
            ->where('category_id', $category->id)->latest()
            ->paginate(10)->withQueryString();

        return view('editorial.category', compact('category', 'articles'));
    }

    public function archive(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));

        $query = Article::with(['category', 'user'])->published()->latest();

        if ($cari !== '') {
            $query->where('title', 'like', "%{$cari}%");
        }

        $articles = $query->paginate(12)->withQueryString();

        return view('editorial.archive', compact('articles', 'cari'));
    }
}
```

## 1.5 Tampilan publik

Buat folder `resources/views/editorial/` lalu buat file `index.blade.php`, `show.blade.php`, `category.blade.php`, `archive.blade.php`. Tiap file diawali:
```blade
@extends('layouts.editorial')

@section('content')
    {{-- isi halaman --}}
@endsection
```
Tampilan ini bebas didesain sesuai selera. Yang penting nama variabelnya cocok dengan yang dikirim Controller (`$latest`, `$article`, `$related`, `$category`, `$articles`, `$cari`).

Contoh menampilkan satu artikel di `editorial/show.blade.php`:
```blade
<article>
    <h1>{{ $article->title }}</h1>
    {!! $article->content !!}
</article>
```

## 1.6 Layout publik (Wajib ada `@livewireScripts`)

`resources/views/layouts/editorial.blade.php`:
```blade
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Situs Saya')</title>
    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-white text-gray-900 antialiased">
    <header><nav><!-- menu --></nav></header>

    <main>@yield('content')</main>

    <footer><!-- footer --></footer>

    @livewireScripts
    @stack('scripts')
</body>
</html>
```
> `@livewireStyles` + `@livewireScripts` wajib. Tanpa ini, menu yang pakai Alpine (mis. dropdown) tidak bisa diklik di halaman publik.

## 1.7 Komponen Livewire admin — gaya class-based (terpisah)

Buat satu per satu **dengan flag `--class`**:
```bash
php artisan make:livewire Admin/Articles/Index --class
php artisan make:livewire Admin/Articles/Create --class
php artisan make:livewire Admin/Articles/Edit --class
php artisan make:livewire Admin/Articles/Form --class
```
> Tanpa `--class`, Livewire v4 bikin **single-file** (file ⚡ gabungan). Kita mau yang terpisah, jadi wajib `--class`.

Hasilnya:
- PHP → `app/Livewire/Admin/Articles/{Index,Create,Edit,Form}.php`
- Blade → `resources/views/livewire/admin/articles/{index,create,edit,form}.blade.php`

### `app/Livewire/Admin/Articles/Index.php`
```php
<?php

namespace App\Livewire\Admin\Articles;

use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $cari = '';

    public function updatingCari(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        DB::table('articles')->where('id', $id)->delete();
        session()->flash('status', 'Artikel dihapus.');
    }

    public function render()
    {
        $articles = DB::table('articles')
            ->leftJoin('categories', 'articles.category_id', '=', 'categories.id')
            ->select('articles.*', 'categories.name as category_name')
            ->when($this->cari !== '', fn ($q) => $q->where('articles.title', 'like', "%{$this->cari}%"))
            ->orderByDesc('articles.created_at')
            ->paginate(15);

        return view('livewire.admin.articles.index', compact('articles'));
    }
}
```

### `app/Livewire/Admin/Articles/Create.php`
```php
<?php

namespace App\Livewire\Admin\Articles;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class Create extends Component
{
    public function render()
    {
        return view('livewire.admin.articles.create');
    }
}
```

### `app/Livewire/Admin/Articles/Edit.php`
```php
<?php

namespace App\Livewire\Admin\Articles;

use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class Edit extends Component
{
    public int $articleId;

    public function mount($article): void
    {
        $this->articleId = (int) $article; // {article} dari rute = ID mentah
    }

    public function render()
    {
        $article = DB::table('articles')->where('id', $this->articleId)->first();
        abort_if(! $article, 404);

        return view('livewire.admin.articles.edit', ['article' => $article]);
    }
}
```

### `app/Livewire/Admin/Articles/Form.php`
```php
<?php

namespace App\Livewire\Admin\Articles;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class Form extends Component
{
    use WithFileUploads;

    public ?int $articleId = null;
    public string $title = '';
    public string $slug = '';
    public string $content = '';
    public string $thumbnail = '';
    public $thumbnailFile = null;
    public ?int $categoryId = null;
    public string $status = 'draft';
    public bool $slugTouched = false;
    public $contentImage = null;

    public function mount($article = null): void
    {
        if ($article) {
            $this->articleId = (int) $article->id;
            $this->title = $article->title;
            $this->slug = $article->slug;
            $this->content = $article->content ?? '';
            $this->thumbnail = $article->thumbnail ?? '';
            $this->categoryId = $article->category_id !== null ? (int) $article->category_id : null;
            $this->status = $article->status;
            $this->slugTouched = true;
        }
    }

    public function updatedTitle(string $value): void
    {
        if (! $this->slugTouched) {
            $this->slug = Str::slug($value);
        }
    }

    public function updatedSlug(string $value): void
    {
        $this->slugTouched = trim($value) !== '';
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('articles', 'slug')->ignore($this->articleId)],
            'content' => ['required', 'string'],
            'thumbnailFile' => ['nullable', 'image', 'max:2048'],
            'categoryId' => ['nullable', 'exists:categories,id'],
            'status' => ['required', 'in:draft,published'],
        ];
    }

    public function updatedContentImage(): void
    {
        $this->validateOnly('contentImage', ['contentImage' => ['required', 'image', 'max:5120']]);
        $path = $this->contentImage->store('content-images', 'public');
        $this->reset('contentImage');
        $this->dispatch('content-image-inserted', url: Storage::disk('public')->url($path));
    }

    public function save(): void
    {
        $data = $this->validate();

        $payload = [
            'title' => $data['title'],
            'slug' => trim($data['slug']) !== '' ? $data['slug'] : Str::slug($data['title']),
            'content' => $data['content'],
            'category_id' => $data['categoryId'],
            'status' => $data['status'],
        ];

        if ($this->thumbnailFile) {
            $payload['thumbnail'] = $this->thumbnailFile->store('thumbnails', 'public');
        } else {
            $payload['thumbnail'] = $this->thumbnail !== '' ? $this->thumbnail : null;
        }

        if ($this->articleId) {
            $payload['updated_at'] = now();
            DB::table('articles')->where('id', $this->articleId)->update($payload);
            $message = 'Artikel diperbarui.';
        } else {
            $payload['user_id'] = auth()->id();
            $payload['created_at'] = now();
            $payload['updated_at'] = now();
            DB::table('articles')->insert($payload);
            $message = 'Artikel disimpan.';
        }

        session()->flash('status', $message);
        $this->redirectRoute('admin.artikel.index');
    }

    public function render()
    {
        $categories = DB::table('categories')->orderBy('name')->get();

        return view('livewire.admin.articles.form', compact('categories'));
    }
}
```
> Catatan: `Form` sengaja memakai `DB::table(...)` (query builder), bukan Eloquent — itu gaya proyek ini untuk bagian admin.

### `resources/views/livewire/admin/articles/index.blade.php`
```blade
<x-slot:header>
    <div class="flex items-center justify-between">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Artikel</h2>
        <a href="{{ route('admin.artikel.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-500">+ Tulis artikel</a>
    </div>
</x-slot:header>

<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-4 rounded-md bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>
        @endif

        <div class="mb-4 max-w-md">
            <input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari judul…"
                class="block w-full rounded-md border-gray-300 shadow-sm" />
        </div>

        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs uppercase text-gray-500">Judul</th>
                        <th class="px-4 py-3 text-left text-xs uppercase text-gray-500">Kategori</th>
                        <th class="px-4 py-3 text-left text-xs uppercase text-gray-500">Status</th>
                        <th class="px-4 py-3 text-left text-xs uppercase text-gray-500">Tanggal</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($articles as $a)
                        <tr wire:key="artikel-{{ $a->id }}">
                            <td class="px-4 py-3 text-sm"><a href="{{ route('admin.artikel.edit', $a->id) }}" class="font-medium hover:underline">{{ $a->title }}</a></td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $a->category_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm">{{ $a->status }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ date('d M Y', strtotime((string) $a->created_at)) }}</td>
                            <td class="px-4 py-3 text-right text-sm whitespace-nowrap">
                                <a href="{{ route('admin.artikel.edit', $a->id) }}" class="text-indigo-600 hover:underline">Edit</a>
                                <button type="button" wire:click="delete({{ $a->id }})" wire:confirm="Hapus artikel ini?" class="text-red-600 hover:underline ms-3">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">Belum ada artikel.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $articles->links() }}</div>
    </div>
</div>
```

### `resources/views/livewire/admin/articles/create.blade.php`
```blade
<x-slot:header>
    <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Tulis artikel</h2>
</x-slot:header>

<div class="py-12">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
            <livewire:admin.articles.form />
        </div>
    </div>
</div>
```

### `resources/views/livewire/admin/articles/edit.blade.php`
```blade
<x-slot:header>
    <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Edit artikel</h2>
</x-slot:header>

<div class="py-12">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
            <livewire:admin.articles.form :article="$article" />
        </div>
    </div>
</div>
```
> `Create` dan `Edit` cuma "pembungkus". Mereka panggil komponen `Form` lewat `<livewire:admin.articles.form />`. Bedanya: `Edit` mengirim data artikel lama lewat `:article="$article"`.

### `resources/views/livewire/admin/articles/form.blade.php`
Form ini yang terpanjang. Intinya: `wire:submit="save"`, input `wire:model="..."`, dan (opsional) editor teks TipTap untuk konten. Contoh minimal tanpa TipTap:
```blade
<form wire:submit="save" class="space-y-4">
    <div>
        <label>Judul</label>
        <input type="text" wire:model.live.debounce.400ms="title" class="block w-full rounded-md border-gray-300" required />
    </div>

    <div>
        <label>Slug</label>
        <input type="text" wire:model.live="slug" class="block w-full rounded-md border-gray-300 font-mono" />
    </div>

    <div>
        <label>Kategori</label>
        <select wire:model.change="categoryId" class="block w-full rounded-md border-gray-300">
            <option value="">— Tanpa kategori —</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}">{{ $c->name }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label>Status</label>
        <select wire:model.change="status" class="block w-full rounded-md border-gray-300">
            <option value="draft">Draft</option>
            <option value="published">Published</option>
        </select>
    </div>

    <div>
        <label>Konten (HTML)</label>
        <textarea wire:model="content" rows="14" class="block w-full rounded-md border-gray-300 font-mono"></textarea>
        <x-input-error for="content" :messages="$errors->get('content')" />
    </div>

    <x-primary-button>
        <span wire:loading.remove wire:target="save">Simpan</span>
        <span wire:loading wire:target="save">Menyimpan…</span>
    </x-primary-button>
</form>
```
> Kalau mau pakai editor TipTap (editor kaya) untuk konten, lihat file asli `resources/views/livewire/admin/articles/form.blade.php` + `resources/js/app.js`. Itu butuh penanganan khusus (`wire:ignore` pada div editor, upload gambar via `wire:model="contentImage"`). Untuk mulai, versi `<textarea>` di atas sudah cukup jalan.

---

# BAGIAN 2 — ABOUT

About = satu blok teks (HTML) yang disunting admin, disimpan di tabel `settings` (seperti "key = value").

## 2.1 Migrasi

```bash
php artisan make:migration create_settings_table
```
Isi `database/migrations/..._create_settings_table.php`:
```php
Schema::create('settings', function (Blueprint $table) {
    $table->string('key')->primary();
    $table->text('value')->nullable();
});
```
```bash
php artisan migrate
```

## 2.2 Model Setting

```bash
php artisan make:model Setting
```

`app/Models/Setting.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    public static function get(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        static::query()->updateOrInsert(['key' => $key], ['value' => $value]);
    }

    public static function defaultAbout(): string
    {
        return <<<'HTML'
<p>Tulis sesuatu tentang situs Anda di sini.</p>
HTML;
    }
}
```

## 2.3 Rute

`routes/web.php`:
```php
// Publik
Route::get('/about', [ArticleController::class, 'about'])->name('about');

// Admin (Livewire, single-file)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::livewire('about', 'about.edit')->name('about.edit');
});
```

## 2.4 Controller publik

Tambahkan ke `app/Http/Controllers/ArticleController.php`:
```php
use App\Models\Setting;
use App\Models\User;

public function about(): View
{
    $penulis = User::orderBy('name')->get();
    $aboutContent = Setting::get('about_content', Setting::defaultAbout());

    return view('editorial.about', compact('penulis', 'aboutContent'));
}
```

## 2.5 Tampilan publik About

`resources/views/editorial/about.blade.php`:
```blade
@extends('layouts.editorial')

@section('title', 'Tentang')

@section('content')
    <section class="max-w-3xl mx-auto px-4 py-20">
        <h1>Tentang</h1>
        <div class="prose">
            {!! $aboutContent !!}
        </div>
    </section>
@endsection
```
> `{!! $aboutContent !!}` menampilkan teks HTML mentah dari admin.

## 2.6 Komponen Livewire admin — gaya view-based (single-file ⚡)

```bash
php artisan make:livewire about.edit
```
> About sederhana, jadi pakai **single-file** (default, tanpa `--class`). Hasilnya satu file gabungan PHP + Blade.

`resources/views/components/about/⚡edit.blade.php`:
```blade
<?php

use App\Models\Setting;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component
{
    public string $content = '';

    public function mount(): void
    {
        $this->content = Setting::get('about_content', Setting::defaultAbout()) ?? '';
    }

    public function save(): void
    {
        $data = $this->validate(['content' => ['required', 'string']]);
        Setting::set('about_content', $data['content']);
        session()->flash('status', 'Konten About diperbarui.');
    }
};
?>

<x-slot:header>
    <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Konten About</h2>
</x-slot:header>

<div class="py-12">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-4 rounded-md bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>
        @endif

        <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
            <form wire:submit="save" class="space-y-4">
                <div>
                    <label for="content" class="block text-sm font-medium text-gray-700">Konten (HTML)</label>
                    <textarea id="content" wire:model="content" rows="14"
                        class="mt-1 block w-full rounded-md border-gray-300 font-mono"></textarea>
                    <x-input-error for="content" :messages="$errors->get('content')" />
                </div>

                <x-primary-button>
                    <span wire:loading.remove wire:target="save">Simpan</span>
                    <span wire:loading wire:target="save">Menyimpan…</span>
                </x-primary-button>
            </form>
        </div>
    </div>
</div>
```

---

# Cek hasil

1. `php artisan serve` + `npm run dev`.
2. Login sebagai admin.
3. `/admin/artikel` → daftar, cari, tambah, edit, hapus.
4. `/admin/about` → sunting teks, Simpan.
5. `/` dan `/about` → tampilan publik memuat data terbaru. Menu dropdown (kalau ada) bisa diklik.

---

# Ringkasan urutan bikin

**Artikel:** Migrasi → Model → Rute → Controller → Tampilan publik → Layout (with `@livewireScripts`) → `make:livewire Admin/Articles/Index --class` (juga Create, Edit, Form).

**About:** Migrasi settings → Model Setting → Rute → fungsi `about()` di Controller → tampilan publik → `make:livewire about.edit` (default, single-file).
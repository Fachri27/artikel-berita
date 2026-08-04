<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    /** ID kategori yang sedang disunting (null saat membuat baru). */
    public ?int $categoryId = null;

    public string $name = '';

    public string $slug = '';

    /** Whether the user has typed in the slug field (stop auto-filling from name). */
    public bool $slugTouched = false;

    /**
     * @param  object|null  $category  baris dari `DB::table('categories')` saat edit, null saat buat.
     */
    public function mount($category = null): void
    {
        if ($category) {
            $this->categoryId = (int) $category->id;
            $this->name = $category->name;
            $this->slug = $category->slug;
            $this->slugTouched = true;
        }
    }

    public function updatedName(string $value): void
    {
        if (! $this->slugTouched) {
            $this->slug = Str::slug($value);
        }
    }

    public function updatedSlug(string $value): void
    {
        $this->slugTouched = trim($value) !== '';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100', Rule::unique('categories', 'slug')->ignore($this->categoryId)],
        ];
    }

    public function save(): void
    {
        $data = $this->validate();

        $payload = [
            'name' => $data['name'],
            'slug' => trim($data['slug']) !== '' ? $data['slug'] : Str::slug($data['name']),
        ];

        if ($this->categoryId) {
            DB::table('categories')->where('id', $this->categoryId)->update($payload);
            $message = 'Kategori diperbarui.';
        } else {
            DB::table('categories')->insert($payload);
            $message = 'Kategori disimpan.';
        }

        session()->flash('status', $message);
        $this->redirectRoute('admin.kategori.index');
    }
};
?>

<div>
    <form wire:submit="save" class="space-y-4">
        {{-- Nama --}}
        <div>
            <x-input-label for="name" value="Nama" />
            <x-text-input
                id="name"
                type="text"
                wire:model.live.debounce.300ms="name"
                class="mt-1 block w-full"
                required
                autofocus
            />
            <x-input-error for="name" :messages="$errors->get('name')" />
        </div>

        {{-- Slug --}}
        <div>
            <x-input-label for="slug" value="Slug" />
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Kosongkan untuk membuat otomatis dari nama.</p>
            <x-text-input
                id="slug"
                type="text"
                wire:model.live.debounce.300ms="slug"
                class="mt-1 block w-full font-mono"
            />
            @if (trim($slug) !== '')
                <p class="mt-1 truncate text-xs text-gray-400 dark:text-gray-500">
                    {{ route('kategori.show', $slug) }}
                </p>
            @endif
            <x-input-error for="slug" :messages="$errors->get('slug')" />
        </div>

        {{-- Aksi --}}
        <div class="flex items-center gap-3 pt-2">
            <x-primary-button>
                <span wire:loading.remove wire:target="save">
                    {{ $categoryId ? 'Simpan' : 'Tambah' }}
                </span>
                <span wire:loading wire:target="save">Menyimpan…</span>
            </x-primary-button>
            <a href="{{ route('admin.kategori.index') }}" class="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400">
                Batal
            </a>
        </div>
    </form>
</div>
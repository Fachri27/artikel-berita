<?php

use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component
{
    public int $categoryId;

    public function mount($category): void
    {
        // Tanpa type-hint model → `{category}` dari rute adalah ID mentah, bukan binding model.
        $this->categoryId = (int) $category;
    }

    /** @return object|null baris dari `DB::table('categories')`. */
    #[Computed]
    public function category()
    {
        $category = DB::table('categories')->where('id', $this->categoryId)->first();

        abort_if(! $category, 404);

        return $category;
    }
};
?>

<x-slot:header>
    <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Edit kategori</h2>
</x-slot:header>

<div class="py-12">
    <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
            <livewire:kategori.kategori :category="$this->category" />
        </div>
    </div>
</div>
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
        $data = $this->validate([
            'content' => ['required', 'string'],
        ]);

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
            <div class="mb-4 rounded-md bg-green-50 px-4 py-3 text-sm font-medium text-green-700 dark:bg-green-900/40 dark:text-green-300">
                {{ session('status') }}
            </div>
        @endif

        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
            <form wire:submit="save" class="space-y-4">
                <div>
                    <label for="content" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Konten (HTML)</label>
                    <textarea
                        id="content"
                        wire:model="content"
                        rows="14"
                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 font-mono"
                    ></textarea>
                    <x-input-error for="content" :messages="$errors->get('content')" />
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <x-primary-button>
                        <span wire:loading.remove wire:target="save">Simpan</span>
                        <span wire:loading wire:target="save">Menyimpan…</span>
                    </x-primary-button>
                </div>
            </form>
        </div>
    </div>
</div>

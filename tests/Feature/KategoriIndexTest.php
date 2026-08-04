<?php

use App\Models\Category;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('index menampilkan daftar kategori', function () {
    Category::factory()->create(['name' => 'Anggaran', 'slug' => 'anggaran']);
    Category::factory()->create(['name' => 'Pasar', 'slug' => 'pasar']);

    Livewire::actingAs($this->admin)
        ->test('kategori.index')
        ->assertSee('Anggaran')
        ->assertSee('Pasar')
        ->assertSee('anggaran')
        ->assertSee('pasar');
});

test('cari memfilter daftar kategori', function () {
    Category::factory()->create(['name' => 'Anggaran', 'slug' => 'anggaran']);
    Category::factory()->create(['name' => 'Pasar Modal', 'slug' => 'pasar-modal']);

    Livewire::actingAs($this->admin)
        ->test('kategori.index')
        ->set('cari', 'pasar')
        ->assertSee('Pasar Modal')
        ->assertDontSee('Anggaran');
});

test('hapus menghapus kategori', function () {
    $category = Category::factory()->create(['name' => 'Anggaran', 'slug' => 'anggaran']);

    Livewire::actingAs($this->admin)
        ->test('kategori.index')
        ->call('delete', $category->id)
        ->assertDontSee('Anggaran')
        ->assertSee('Belum ada kategori');

    $this->assertDatabaseMissing('categories', ['id' => $category->id]);
});

test('index menampilkan pesan kosong saat tidak ada kategori', function () {
    Livewire::actingAs($this->admin)
        ->test('kategori.index')
        ->assertSee('Belum ada kategori');
});

test('index menampilkan pesan kosong saat pencarian tidak cocok', function () {
    Category::factory()->create(['name' => 'Anggaran', 'slug' => 'anggaran']);

    Livewire::actingAs($this->admin)
        ->test('kategori.index')
        ->set('cari', 'tidak-ada')
        ->assertSee('Tidak ada kategori untuk')
        ->assertSee('tidak-ada');
});
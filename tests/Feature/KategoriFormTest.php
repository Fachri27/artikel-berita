<?php

use App\Models\Category;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('kategori dapat dibuat dan slug dibuat otomatis dari nama', function () {
    Livewire::actingAs($this->admin)
        ->test('kategori.kategori')
        ->set('name', 'Anggaran Bulanan')
        ->set('slug', '') // belum disentuh -> tetap otomatis
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.kategori.index'))
        ->assertSessionHas('status', 'Kategori disimpan.');

    $this->assertDatabaseHas('categories', [
        'name' => 'Anggaran Bulanan',
        'slug' => 'anggaran-bulanan',
    ]);
});

test('slug mengikuti nama secara langsung saat belum disentuh', function () {
    Livewire::actingAs($this->admin)
        ->test('kategori.kategori')
        ->set('name', 'Pasar Modal')
        ->assertSet('slug', 'pasar-modal');
});

test('slug manual tidak ditimpa oleh perubahan nama', function () {
    Livewire::actingAs($this->admin)
        ->test('kategori.kategori')
        ->set('slug', 'kode-kustom')
        ->set('name', 'Investasi')
        ->assertSet('slug', 'kode-kustom');
});

test('nama wajib diisi', function () {
    Livewire::actingAs($this->admin)
        ->test('kategori.kategori')
        ->set('name', '')
        ->call('save')
        ->assertHasErrors(['name' => 'required']);
});

test('slug harus unik', function () {
    Category::factory()->create(['slug' => 'sudah-ada']);

    Livewire::actingAs($this->admin)
        ->test('kategori.kategori')
        ->set('name', 'Rubrik Baru')
        ->set('slug', 'sudah-ada')
        ->call('save')
        ->assertHasErrors(['slug' => 'unique']);
});

test('kategori yang ada dapat diperbarui dan slug-nya tetap', function () {
    $category = Category::factory()->create([
        'name' => 'Anggaran',
        'slug' => 'anggaran',
    ]);

    Livewire::actingAs($this->admin)
        ->test('kategori.kategori', ['category' => $category])
        ->assertSet('name', 'Anggaran')
        ->assertSet('slug', 'anggaran')
        ->set('name', 'Anggaran Rumah')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.kategori.index'))
        ->assertSessionHas('status', 'Kategori diperbarui.');

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => 'Anggaran Rumah',
        'slug' => 'anggaran', // tidak berubah karena slug sudah disentuh
    ]);
});

test('slug unik mengabaikan kategori yang sedang disunting', function () {
    $category = Category::factory()->create(['slug' => 'investasi']);

    Livewire::actingAs($this->admin)
        ->test('kategori.kategori', ['category' => $category])
        ->set('name', $category->name)
        ->call('save')
        ->assertHasNoErrors();
});
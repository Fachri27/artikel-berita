<?php

use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('admin dapat membuka halaman edit tentang', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.about.edit'))
        ->assertOk()
        ->assertSee('Konten About');
});

test('konten tentang dapat diperbarui', function () {
    Livewire::actingAs($this->admin)
        ->test('about.edit')
        ->set('content', '<p>Konten baru</p>')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Konten About diperbarui.');

    $this->assertDatabaseHas('settings', [
        'key' => 'about_content',
        'value' => '<p>Konten baru</p>',
    ]);
});

test('konten tentang wajib diisi', function () {
    Livewire::actingAs($this->admin)
        ->test('about.edit')
        ->set('content', '')
        ->call('save')
        ->assertHasErrors(['content' => 'required']);
});

test('tamu diarahkan ke halaman login', function () {
    $this->get(route('admin.about.edit'))
        ->assertRedirect(route('login'));
});

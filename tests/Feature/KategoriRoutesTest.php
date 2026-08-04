<?php

use App\Models\Category;
use App\Models\User;

test('admin dapat membuka halaman daftar kategori', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.kategori.index'))
        ->assertOk()
        ->assertSee('Kategori');
});

test('admin dapat membuka halaman tambah kategori', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.kategori.create'))
        ->assertOk()
        ->assertSee('Tambah kategori');
});

test('admin dapat membuka halaman edit kategori', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.kategori.edit', $category))
        ->assertOk()
        ->assertSee('Edit kategori')
        ->assertSee($category->name);
});

test('penulis tidak dapat mengakses halaman kategori admin', function () {
    $author = User::factory()->create(['role' => 'author']);

    $this->actingAs($author)
        ->get(route('admin.kategori.index'))
        ->assertForbidden();
});

test('tamu diarahkan ke halaman login', function () {
    $this->get(route('admin.kategori.index'))
        ->assertRedirect(route('login'));
});
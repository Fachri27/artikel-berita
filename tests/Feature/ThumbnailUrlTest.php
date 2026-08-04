<?php

use App\Models\Article;

test('thumbnail_url menambahkan prefix storage untuk path unggahan', function () {
    $article = new Article(['thumbnail' => 'thumbnails/gambar.jpg']);

    expect($article->thumbnail_url)->toEndWith('/storage/thumbnails/gambar.jpg');
});

test('thumbnail_url apa adanya untuk URL eksternal', function () {
    $article = new Article(['thumbnail' => 'https://picsum.photos/seed/abc/1200/700']);

    expect($article->thumbnail_url)->toBe('https://picsum.photos/seed/abc/1200/700');
});

test('thumbnail_url null saat tidak ada thumbnail', function () {
    $article = new Article(['thumbnail' => null]);

    expect($article->thumbnail_url)->toBeNull();
});
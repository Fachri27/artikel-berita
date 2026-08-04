<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Redaksi Lembar',
            'email' => 'redaksi@lembar.id',
        ]);

        $authors = User::factory(4)->create(['role' => 'author']);

        $penulis = $authors->merge([$admin]);

        $categories = [
            ['name' => 'Anggaran', 'slug' => 'anggaran'],
            ['name' => 'Pasar', 'slug' => 'pasar'],
            ['name' => 'Rupiah', 'slug' => 'rupiah'],
            ['name' => 'Investasi', 'slug' => 'investasi'],
            ['name' => 'Keseharian', 'slug' => 'keseharian'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }

        // [judul, slug-kategori]
        $pieces = [
            ['Cara membuat anggaran 50/30/20 yang benar-benar dipakai', 'anggaran'],
            ['Membaca laporan keuangan tanpa jurusan akuntansi', 'investasi'],
            ['Kenapa rupiah melemah, dan apa urusanmu', 'rupiah'],
            ['Tiga pertanyaan sebelum membeli saham pertamamu', 'pasar'],
            ['Menabung untuk anak tanpa jadi orang tua galau', 'keseharian'],
            ['Dana darurat: berapa sih yang cukup?', 'anggaran'],
            ['Reksa dana pasar uang untuk pemula yang benci risiko', 'investasi'],
            ['Catatan kecil soal bunga dan utang konsumtif', 'keseharian'],
            ['IHSG naik, lalu kenapa reksadananku turun?', 'pasar'],
            ['Inflasi diam-diam memakan tabunganmu', 'rupiah'],
            ['Cara memilih reksa dana tanpa terjebuk iklan', 'investasi'],
            ['Anggaran pasangan: uang bersama atau tetap terpisah?', 'keseharian'],
        ];

        foreach ($pieces as $i => $piece) {
            $category = Category::where('slug', $piece[1])->first();

            Article::factory()->create([
                'title' => $piece[0],
                'slug' => Str::slug($piece[0]),
                'category_id' => $category->id,
                'user_id' => $penulis->random()->id,
                'status' => 'published',
                'content' => collect(fake()->paragraphs(7))
                    ->map(fn (string $p) => '<p>'.$p.'</p>')
                    ->implode(''),
                'thumbnail' => 'https://picsum.photos/seed/lembar-'.$i.'/1200/700',
            ]);
        }

        Article::factory(28)->create();

        Setting::set('about_content', Setting::defaultAbout());
    }
}
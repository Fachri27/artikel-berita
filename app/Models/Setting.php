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
<p>Lembar adalah publikasi keuangan untuk anak muda Indonesia. Kami menulis soal anggaran, pasar, rupiah, dan investasi — tanpa jargon, tanpa janji cepat kaya, tanpa afiliasi tersembunyi.</p>
<p>Kami percaya literasi keuangan bukan soal rumus yang rumit, melainkan kebiasaan kecil yang diulang. Satu anggaran yang benar-benar dipakai lebih baik daripada sepuluh teori yang dihafal. Karena itu kami menulis pelan-pelan: tiap tulisan cukup panjang untuk dipahami, cukup pendek untuk diterapkan akhir pekan.</p>
<p>Edaran mingguan kami terbit tiap Senin — ringkasan tulisan baru ditambah satu angka keuangan minggu ini. Gratis, berhenti kapan saja.</p>
HTML;
    }
}
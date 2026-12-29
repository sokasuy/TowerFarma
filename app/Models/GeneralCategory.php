<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tabel msgeneralcategorylist milik aplikasi desktop; hanya dibaca.
 */
class GeneralCategory extends Model
{
    protected $table = 'msgeneralcategorylist';

    public $timestamps = false;

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return array_values(static::query()->orderBy('kategori')->pluck('kategori')->all());
    }

    /**
     * Kategori yang boleh diisi lewat web. locked NULL dianggap tidak terkunci.
     *
     * @return list<string>
     */
    public static function editableNames(): array
    {
        return array_values(static::query()
            ->where(fn ($query) => $query->where('locked', false)->orWhereNull('locked'))
            ->orderBy('kategori')
            ->pluck('kategori')
            ->all());
    }
}

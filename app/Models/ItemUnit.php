<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel msitemunit: satuan per item, tepat satu yang utama.
 *
 * @property int $rid
 * @property string $kodeitem
 * @property string $satuan
 * @property bool $utama
 */
#[Fillable(['kodeitem', 'satuan', 'utama', 'updated_at', 'userid'])]
class ItemUnit extends Model
{
    protected $table = 'msitemunit';

    protected $primaryKey = 'rid';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['utama' => 'boolean'];
    }
}

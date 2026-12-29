<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel msformlist: daftar form yang bisa diatur hak aksesnya. rid dan created_at diisi database.
 *
 * @property int $rid
 * @property string $formname
 * @property string $displayname
 */
#[Fillable(['formname', 'displayname', 'submenucode', 'menucode', 'groupmenucode', 'updated_at', 'userid'])]
class FormList extends Model
{
    protected $table = 'msformlist';

    protected $primaryKey = 'rid';

    public $timestamps = false;

    /**
     * @return array<string, string> formname => displayname
     */
    public static function options(): array
    {
        return static::query()->orderBy('displayname')->pluck('displayname', 'formname')->all();
    }
}

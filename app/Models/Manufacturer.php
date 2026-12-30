<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel msmanufacturer dipakai bersama aplikasi desktop. rid dan created_at diisi database.
 *
 * @property int $rid
 * @property string|null $namapabrik
 * @property bool $discontinue
 * @property CarbonInterface|null $tgldiscontinue
 */
#[Fillable(['namapabrik', 'discontinue', 'tgldiscontinue', 'updated_at', 'userid'])]
class Manufacturer extends Model
{
    protected $table = 'msmanufacturer';

    protected $primaryKey = 'rid';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['discontinue' => 'boolean', 'tgldiscontinue' => 'date'];
    }
}

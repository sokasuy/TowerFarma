<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel mswarehouse dipakai bersama aplikasi desktop. rid dan created_at diisi database.
 * Kunci di database adalah (kodecabang, kodegudang); Eloquent memakai rid.
 *
 * @property int $rid
 * @property string $kodecabang
 * @property string $kodegudang
 * @property string $namagudang
 */
#[Fillable(['kodecabang', 'kodegudang', 'namagudang', 'updated_at', 'userid'])]
class Warehouse extends Model
{
    protected $table = 'mswarehouse';

    protected $primaryKey = 'rid';

    public $timestamps = false;
}

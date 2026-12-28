<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tabel msbranch milik aplikasi desktop; hanya dibaca.
 *
 * @property string $kodecabang
 * @property string $namacabang
 */
class Branch extends Model
{
    protected $table = 'msbranch';

    public $timestamps = false;
}

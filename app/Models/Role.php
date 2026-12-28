<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel msrole dipakai bersama aplikasi desktop. rid dan created_at diisi database.
 *
 * @property string $rolename
 * @property string|null $superid
 */
#[Fillable(['rolename', 'superid'])]
class Role extends Model
{
    public const SUPERUSER = 'superuser';

    public const ADMIN = 'admin';

    /** Role yang hanya boleh diberikan dan dikelola oleh superuser. */
    public const PRIVILEGED = [self::SUPERUSER, self::ADMIN];

    protected $table = 'msrole';

    protected $primaryKey = 'rolename';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;
}

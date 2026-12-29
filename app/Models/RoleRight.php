<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabel msroleright: hak sebuah role atas satu form. rid dan created_at diisi database.
 *
 * @property int $rid
 * @property string $role
 * @property string $formname
 * @property bool $melihat
 * @property bool $menambah
 * @property bool $memperbaharui
 * @property bool $menghapus
 * @property bool $mencetak
 */
#[Fillable(['role', 'formname', 'melihat', 'menambah', 'memperbaharui', 'menghapus', 'mencetak', 'superid', 'updated_at'])]
class RoleRight extends Model
{
    public const RIGHTS = ['melihat', 'menambah', 'memperbaharui', 'menghapus', 'mencetak'];

    protected $table = 'msroleright';

    protected $primaryKey = 'rid';

    public $timestamps = false;

    /**
     * Superuser selalu punya semua hak. Selain superuser tidak boleh mengatur hak admin atau rolenya sendiri.
     *
     * @return list<string>
     */
    public static function rolesEditableBy(User $actor): array
    {
        $excluded = $actor->isSuperuser() ? [Role::SUPERUSER] : [...Role::PRIVILEGED, $actor->role];

        return array_values(Role::query()
            ->orderBy('rolename')
            ->get()
            ->map(fn (Role $role): string => $role->rolename)
            ->reject(fn (string $name): bool => in_array($name, $excluded, true))
            ->all());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return array_fill_keys(self::RIGHTS, 'boolean');
    }
}

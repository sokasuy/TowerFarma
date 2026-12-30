<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class UniqueIgnoringCase implements ValidationRule
{
    /**
     * @param  class-string<Model>  $model
     * @param  literal-string  $column
     * @param  array<string, string>  $scope  kolom => nilai; keunikan hanya diperiksa di dalamnya
     */
    public function __construct(
        private string $model,
        private string $column,
        private ?Model $ignore = null,
        private array $scope = [],
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $exists = $this->model::query()
            ->where($this->scope)
            ->whereRaw("lower({$this->column}) = ?", [Str::lower((string) $value)])
            ->when($this->ignore, fn ($query) => $query->whereKeyNot($this->ignore->getKey()))
            ->exists();

        if ($exists) {
            $fail(':attribute tersebut sudah dipakai.');
        }
    }
}

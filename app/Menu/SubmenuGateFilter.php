<?php

namespace App\Menu;

use ColorlibHQ\AdminLte\Menu\Filters\GateFilter;

/**
 * GateFilter bawaan tidak memeriksa `can` di dalam submenu. Filter ini memeriksanya,
 * dan membuang menu induk yang tidak punya anak tersisa.
 */
class SubmenuGateFilter extends GateFilter
{
    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    public function transform(array $item): ?array
    {
        $item = parent::transform($item);

        if (! isset($item['submenu'])) {
            return $item;
        }

        $item['submenu'] = array_values(array_filter(array_map($this->transform(...), $item['submenu'])));

        return $item['submenu'] === [] ? null : $item;
    }
}

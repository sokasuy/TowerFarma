<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuthorizeForm
{
    /**
     * Cocokkan aksi route dengan hak di Master Role Right. Aksi yang tidak dikenal dianggap mengubah data.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $formName): Response
    {
        $right = match (Str::afterLast((string) $request->route()?->getName(), '.')) {
            // Kunci edit: controller-nya masih mensyaratkan hak memperbaharui atau menghapus.
            'index', 'show', 'edit', 'lock' => 'melihat',
            'create', 'store' => 'menambah',
            'destroy' => 'menghapus',
            'print' => 'mencetak',
            default => 'memperbaharui',
        };

        Gate::authorize($formName, $right);

        return $next($request);
    }
}

<?php
namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Inertia\Inertia;

abstract class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    protected function inertia(string $component, array $props = []): \Inertia\Response
    {
        return Inertia::render($component, $props);
    }

    protected function backWith(string $message, string $type = 'success'): \Illuminate\Http\RedirectResponse
    {
        return redirect()->back()->with('message', ['type' => $type, 'text' => $message]);
    }

    protected function paginateProps($query, int $perPage = 15): array
    {
        $p = $query->paginate($perPage)->withQueryString();
        return [
            'data' => $p->items(),
            'meta' => [
                'current_page' => $p->currentPage(),
                'last_page' => $p->lastPage(),
                'per_page' => $p->perPage(),
                'total' => $p->total(),
            ],
            'links' => $p->linkCollection(),
        ];
    }
}

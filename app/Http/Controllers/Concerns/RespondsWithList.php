<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait RespondsWithList
{
    /**
     * Return the results-only partial for ajax (live search / ajax pagination)
     * requests, or the full page otherwise.
     */
    protected function renderList(Request $request, string $fullView, string $partialView, array $data)
    {
        if ($request->ajax()) {
            return view($partialView, $data);
        }

        return view($fullView, $data);
    }
}

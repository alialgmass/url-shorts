<?php

namespace App\Http\Controllers;

use App\Models\Link;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LinkController extends Controller
{
    public function index(Request $request): Response
    {
        $links = $request->user()
            ->links()
            ->when($request->search, function ($query, $search) {
                $query->whereAny(['title', 'original_url', 'short_code'], 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();
        dd($links);

        return Inertia::render('links/Link', [
            'links' => $links,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'original_url' => ['required', 'url', 'max:2048'],
            'is_active' => ['boolean'],
        ]);

        $request->user()->links()->create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Link created.')]);

        return back();
    }

    public function update(Request $request, Link $link): RedirectResponse
    {
        $this->authorize('update', $link);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'original_url' => ['required', 'url', 'max:2048'],
            'is_active' => ['boolean'],
        ]);

        $link->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Link updated.')]);

        return back();
    }

    public function destroy(Request $request, Link $link): RedirectResponse
    {
        $this->authorize('delete', $link);

        $link->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Link deleted.')]);

        return back();
    }
}

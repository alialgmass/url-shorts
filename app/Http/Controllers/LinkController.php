<?php

namespace App\Http\Controllers;

use App\Http\Requests\LinkStoreRequest;
use App\Http\Requests\LinkUpdateRequest;
use App\Models\Link;
use App\Services\LinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LinkController extends Controller
{
    public function __construct(
        private readonly LinkService $linkService
    ) {}

    public function index(Request $request): Response
    {
        $search = $request->search;

        return Inertia::render('links/Link', [
            'links' => $this->linkService->searchUserLinks(
                $request->user(),
                $search
            ),
            'search' => $search,
        ]);
    }

    public function store(LinkStoreRequest $request): RedirectResponse
    {
        $this->linkService->create($request->user(), $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Link created.')]);

        return back();
    }

    public function update(LinkUpdateRequest $request, Link $link): RedirectResponse
    {


        $this->linkService->update($link, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Link updated.')]);

        return back();
    }

    public function destroy(Request $request, Link $link): RedirectResponse
    {


        $this->linkService->delete($link);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Link deleted.')]);

        return back();
    }
}

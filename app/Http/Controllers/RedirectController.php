<?php

namespace App\Http\Controllers;

use App\Services\LinkService;
use Illuminate\Http\RedirectResponse;

class RedirectController extends Controller
{
    public function __construct(
        private readonly LinkService $linkService
    ) {}

    public function __invoke(string $shortCode): RedirectResponse
    {
        $link = $this->linkService->findByShortCode($shortCode);

        if (! $link) {
            abort(404);
        }

        $this->linkService->incrementClicks($link);

        return redirect()->away($link->original_url);
    }
}

<?php

namespace App\Services;

use App\Jobs\ProcessClick;
use App\Models\Link;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class LinkService
{
    public function findByShortCode(string $shortCode): ?Link
    {
        return Cache::remember("link:redirect:{$shortCode}", 3600, function () use ($shortCode) {
            return Link::query()
                ->where('short_code', $shortCode)
                ->where('is_active', true)
                ->first();
        });
    }

    public function incrementClicks(Link $link): void
    {
        ProcessClick::dispatch($link);
    }

    public function searchUserLinks(User $user, ?string $search): LengthAwarePaginator
    {
        return $user->links()
            ->when($search, fn ($q, $s) => $q->whereAny(
                ['title', 'original_url', 'short_code'],
                'like',
                "%{$s}%"
            ))
            ->latest()
            ->paginate(10)
            ->withQueryString();
    }

    public function create(User $user, array $data): Link
    {
        return $user->links()->create($data);
    }

    public function update(Link $link, array $data): Link
    {
        $this->flushCache($link);

        $link->update($data);

        return $link;
    }

    public function delete(Link $link): ?bool
    {
        $this->flushCache($link);

        return $link->delete();
    }

    public function flushCache(Link $link): void
    {
        Cache::forget("link:redirect:{$link->short_code}");
    }
}

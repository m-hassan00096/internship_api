<?php

namespace App\Services\V1\Client;

use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Helpers\MediaUrl;
use App\Http\Resources\V1\Client\ClientCategoryResource;
use App\Models\Category;
use App\Models\User;

class ClientHeaderService
{
    /**
     * Build shared navbar payload for guests and authenticated clients.
     *
     * @return array<string, mixed>
     */
    public function getHeader(?User $user): array
    {
        $isClient = $user instanceof User
            && $user->role === UserScope::CLIENT
            && $user->user_active === UserActive::ACTIVE;

        $client = $isClient ? $user : null;

        $categories = Category::active()
            ->withPublishedRoomsCount()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return [
            'isAuthenticated' => $client !== null ? 1 : 0,
            'user' => $client !== null ? [
                'id' => $client->id,
                'name' => $client->name,
                'email' => $client->email,
                'avatar' => MediaUrl::from($client->avatar),
            ] : null,
            'counters' => [
                'favoritesCount' => 0,
                'myHomeRoomsCount' => 0,
            ],
            'categories' => ClientCategoryResource::collection($categories)->resolve(),
        ];
    }
}

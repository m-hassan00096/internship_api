<?php

namespace App\Services\V1\Client;

use App\Http\Resources\V1\Client\ClientContactInfoResource;
use App\Models\ContactInfo;
use App\Models\Page;

class ClientFooterService
{
    /**
     * Fetch active CMS pages and storefront contact info for the site footer.
     *
     * @return array<string, mixed>
     */
    public function getFooter(): array
    {
        $contact = ContactInfo::instance();
        $pages = Page::active()->orderBy('id')->get();

        return [
            'pages' => $pages->map(static fn (Page $page): array => [
                'id' => $page->id,
                'slug' => $page->slug,
                'title' => $page->localizedTitle(),
            ])->values()->all(),
            'contactInfo' => (new ClientContactInfoResource($contact))->resolve(),
        ];
    }
}

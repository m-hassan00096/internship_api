<?php

namespace App\Services\V1\Client;

use App\Models\ContactInfo;
use App\Models\Page;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ClientCmsService
{
    public function getContactInfo(): ContactInfo
    {
        return ContactInfo::instance();
    }

    public function getActivePageBySlug(string $slug): Page
    {
        $page = Page::active()->where('slug', $slug)->first();

        if (! $page) {
            throw new NotFoundHttpException(__('client/cms.errors.page_not_found'));
        }

        return $page;
    }
}

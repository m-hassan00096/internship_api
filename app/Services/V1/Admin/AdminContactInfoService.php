<?php

namespace App\Services\V1\Admin;

use App\Models\ContactInfo;

class AdminContactInfoService
{
    public function getContactInfo(): ContactInfo
    {
        return ContactInfo::instance();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateContactInfo(array $data): ContactInfo
    {
        $contact = ContactInfo::instance();

        $contact->update([
            'phone' => $data['phone'] ?? $contact->phone,
            'whatsapp' => array_key_exists('whatsapp', $data) ? $data['whatsapp'] : $contact->whatsapp,
            'email' => $data['email'] ?? $contact->email,
            'working_hours' => array_key_exists('working_hours', $data) ? $data['working_hours'] : $contact->working_hours,
        ]);

        return $contact->fresh();
    }
}

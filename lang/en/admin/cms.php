<?php

return [
    'active' => 'Active',
    'inactive' => 'Inactive',
    'categories' => [
        'created' => 'Category created successfully.',
        'updated' => 'Category updated successfully.',
        'status_updated' => 'Category status updated successfully.',
        'not_found' => 'Category not found.',
    ],
    'tags' => [
        'created' => 'Tag created successfully.',
        'updated' => 'Tag updated successfully.',
        'status_updated' => 'Tag status updated successfully.',
        'not_found' => 'Tag not found.',
    ],
    'faq' => [
        'status' => [
            'active' => 'Active',
            'inactive' => 'Inactive',
        ],
        'messages' => [
            'retrieved' => 'FAQs retrieved successfully.',
            'created' => 'FAQ created and published to Help Center successfully.',
            'updated' => 'FAQ updated successfully.',
            'status_updated' => 'FAQ status updated successfully.',
            'deleted' => 'FAQ deleted successfully.',
        ],
        'errors' => [
            'not_found' => 'The requested FAQ was not found.',
            'validation_failed' => 'Invalid FAQ data, please review required fields.',
        ],
        'attributes' => [
            'category' => 'Question Topic',
            'question_ar' => 'Question in Arabic',
            'question_en' => 'Question in English',
            'answer_ar' => 'Answer in Arabic',
            'answer_en' => 'Answer in English',
            'status' => 'Status',
            'order' => 'Order',
        ],
    ],
    'contact' => [
        'messages' => [
            'retrieved' => 'Contact info retrieved successfully.',
            'updated' => 'Contact info updated successfully and published to the platform.',
        ],
        'preview' => [
            'client_url' => 'baytfolio.com/contact',
            'client_button' => 'Client Version',
            'header_title' => 'Investor Support Center',
            'header_subtitle' => 'We are here to answer your questions',
            'working_hours_label' => 'Official Working Hours:',
            'whatsapp_action' => 'Contact',
            'copyright' => 'BaytFolio Asset Management © 2026',
        ],
        'stats' => [
            'phone_calls' => [
                'label' => 'Phone Calls',
                'trend' => '+18% this week',
            ],
            'whatsapp_chats' => [
                'label' => 'WhatsApp Chats',
                'trend' => 'Stable',
            ],
        ],
        'security' => [
            'banner_title' => 'Approved Contact Settings Log',
            'banner_description' => 'This section is dedicated exclusively to direct technical contact information (phone, WhatsApp, email, and working hours) without maps or support ticket systems.',
            'admin_name' => 'Abdulrahman Al-Shehri (Super Admin)',
            'sync_status' => 'Live DNS Sync',
        ],
        'attributes' => [
            'phone' => 'Direct Phone Number',
            'whatsapp' => 'Dedicated WhatsApp Number',
            'email' => 'Support Email',
            'working_hours' => 'Working & Support Hours',
        ],
    ],
    'pages' => [
        'status' => [
            'active' => 'Published & Active',
            'inactive' => 'Inactive',
        ],
        'messages' => [
            'retrieved' => 'CMS pages retrieved successfully.',
            'updated' => 'Page content and changes saved successfully.',
            'status_updated' => 'Page publication status updated successfully.',
        ],
        'errors' => [
            'not_found' => 'The requested page was not found.',
        ],
        'attributes' => [
            'title_ar' => 'Page Title in Arabic',
            'title_en' => 'Page Title in English',
            'document_code' => 'Document Reference Code',
            'last_updated_date' => 'Last Updated Date',
            'status' => 'Publication Status',
            'sections' => 'Content Sections',
        ],
    ],
];

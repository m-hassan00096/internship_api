<?php

return [
    'active' => 'نشط',
    'inactive' => 'معطل',
    'categories' => [
        'created' => 'تم إنشاء التصنيف بنجاح.',
        'updated' => 'تم تحديث بيانات التصنيف بنجاح.',
        'status_updated' => 'تم تحديث حالة التصنيف بنجاح.',
        'not_found' => 'التصنيف المطلوب غير موجود.',
    ],
    'tags' => [
        'created' => 'تم إنشاء التاج بنجاح.',
        'updated' => 'تم تحديث بيانات التاج بنجاح.',
        'status_updated' => 'تم تحديث حالة التاج بنجاح.',
        'not_found' => 'التاج المطلوب غير موجود.',
    ],
    'faq' => [
        'status' => [
            'active' => 'نشط',
            'inactive' => 'معطل',
        ],
        'messages' => [
            'retrieved' => 'تم استرجاع الأسئلة الشائعة بنجاح.',
            'created' => 'تم إضافة السؤال بنجاح ونشره في مركز المساعدة.',
            'updated' => 'تم تحديث السؤال بنجاح.',
            'status_updated' => 'تم تحديث حالة السؤال بنجاح.',
            'deleted' => 'تم حذف السؤال بنجاح.',
        ],
        'errors' => [
            'not_found' => 'السؤال المطلوب غير موجود.',
            'validation_failed' => 'بيانات السؤال غير مكتملة، يرجى مراجعة الحقول المطلوبة.',
        ],
        'attributes' => [
            'category' => 'موضوع السؤال',
            'question_ar' => 'السؤال باللغة العربية',
            'question_en' => 'السؤال باللغة الإنجليزية',
            'answer_ar' => 'الإجابة باللغة العربية',
            'answer_en' => 'الإجابة باللغة الإنجليزية',
            'status' => 'الحالة',
            'order' => 'الترتيب',
        ],
    ],
    'contact' => [
        'messages' => [
            'retrieved' => 'تم استرجاع بيانات التواصل بنجاح.',
            'updated' => 'تم تحديث بيانات التواصل بنجاح ونشرها على المنصة.',
        ],
        'preview' => [
            'client_url' => 'baytfolio.com/contact',
            'client_button' => 'نسخة العميل',
            'header_title' => 'مركز مساندة المستثمرين',
            'header_subtitle' => 'نحن هنا للإجابة على استفساراتكم',
            'working_hours_label' => 'أوقات العمل الرسمية:',
            'whatsapp_action' => 'تواصل',
            'copyright' => 'BaytFolio Asset Management © 2026',
        ],
        'stats' => [
            'phone_calls' => [
                'label' => 'مكالمة هاتفية',
                'trend' => '+18% هذا الأسبوع',
            ],
            'whatsapp_chats' => [
                'label' => 'محادثة واتساب',
                'trend' => 'مستقر',
            ],
        ],
        'security' => [
            'banner_title' => 'سجل إعدادات الاتصال المعتمد',
            'banner_description' => 'هذا القسم مخصص حصرياً للمعلومات الفنية المباشرة (الهاتف، والواتساب، البريد، ومواعيد العمل) دون خرائط جغرافية أو أنظمة تذاكر دعم.',
            'admin_name' => 'عبد الرحمن الشهري (Super Admin)',
            'sync_status' => 'Live DNS Sync',
        ],
        'attributes' => [
            'phone' => 'رقم الهاتف المباشر',
            'whatsapp' => 'رقم WhatsApp المخصص',
            'email' => 'البريد الإلكتروني للدعم',
            'working_hours' => 'مواعيد تقديم الدعم والخدمة',
        ],
    ],
    'pages' => [
        'status' => [
            'active' => 'منشورة ونشطة',
            'inactive' => 'معطلة',
        ],
        'messages' => [
            'retrieved' => 'تم استرجاع صفحات إدارة المحتوى بنجاح.',
            'updated' => 'تم حفظ التغييرات وتحديث محتوى الصفحة بنجاح.',
            'status_updated' => 'تم تحديث حالة نشر الصفحة بنجاح.',
        ],
        'errors' => [
            'not_found' => 'الصفحة المطلوبة غير موجودة.',
        ],
        'attributes' => [
            'title_ar' => 'عنوان الصفحة بالعربية',
            'title_en' => 'عنوان الصفحة بالإنجليزية',
            'document_code' => 'رمز الوثيقة',
            'last_updated_date' => 'تاريخ آخر تحديث',
            'status' => 'حالة النشر',
            'sections' => 'بنود المحتوى',
        ],
    ],
];

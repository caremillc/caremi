<?php

declare(strict_types=1);

return [
    'welcome' => 'مرحبًا بك في {name}',

    'navigation' => [
        'home' => 'الرئيسية',
        'dashboard' => 'لوحة التحكم',
        'settings' => 'الإعدادات',
        'notifications' => 'الإشعارات',
        'logout' => 'تسجيل الخروج',
    ],

    'actions' => [
        'save' => 'حفظ',
        'cancel' => 'إلغاء',
        'delete' => 'حذف',
        'edit' => 'تعديل',
        'search' => 'بحث',
    ],

    'status' => [
        'success' => 'تمت العملية بنجاح.',
        'failed' => 'تعذر إكمال العملية.',
    ],

    'notifications' => '{count, plural, '
        . 'zero {لا توجد إشعارات} '
        . 'one {إشعار واحد} '
        . 'two {إشعاران} '
        . 'few {# إشعارات} '
        . 'many {# إشعارًا} '
        . 'other {# إشعار}}',
];

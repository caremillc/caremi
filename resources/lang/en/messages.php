<?php

declare(strict_types=1);

return [
    'welcome' => 'Welcome to {name}',

    'navigation' => [
        'home' => 'Home',
        'dashboard' => 'Dashboard',
        'settings' => 'Settings',
        'notifications' => 'Notifications',
        'logout' => 'Sign out',
    ],

    'actions' => [
        'save' => 'Save',
        'cancel' => 'Cancel',
        'delete' => 'Delete',
        'edit' => 'Edit',
        'search' => 'Search',
    ],

    'status' => [
        'success' => 'Operation completed successfully.',
        'failed' => 'The operation could not be completed.',
    ],

    'notifications' => '{count, plural, '
        . '=0 {No notifications} '
        . 'one {# notification} '
        . 'other {# notifications}}',
];
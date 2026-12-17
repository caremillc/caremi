<?php

$view->extend('layouts.app');

$view->section(
    'title',
    'Careminate'
);

?>

<h1>
    <?= $view->escape(
        is_string($data['name'] ?? null)
            ? $data['name']
            : 'Careminate'
    ) ?>
</h1>

<?= $view->partial(
    'partials.notice',
    [
        'message' => 'View infrastructure ready.',
    ]
) ?>
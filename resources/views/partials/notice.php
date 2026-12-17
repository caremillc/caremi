<p>
    <?= $view->escape(
        is_string($data['message'] ?? null)
            ? $data['message']
            : ''
    ) ?>
</p>
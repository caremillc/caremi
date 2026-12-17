<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">

    <title>
        <?= $view->yieldSection(
            'title',
            'Careminate'
        ) ?>
    </title>
</head>
<body>

    <?= $view->yieldSection('content') ?>

</body>
</html>
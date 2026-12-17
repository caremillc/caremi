<form method="post" action="/login">

    <?= $view->csrfField($data['csrfToken']) ?>

    <input type="hidden" name="_token" value="...">

    <label for="email">Email address</label>

    <input
        id="email"
        type="email"
        name="email"
        required>

    <label for="password">Password</label>

    <input
        id="password"
        type="password"
        name="password"
        required>

    <button type="submit">
        Sign in
    </button>

</form>
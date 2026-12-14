<?php

/*
 * The backend's root, which sends visitors to the site.
 */

test('the home page redirects to the showcase site', function () {
    $response = $this->get('/');

    $response->assertRedirect(config('app.frontend_url'));
});

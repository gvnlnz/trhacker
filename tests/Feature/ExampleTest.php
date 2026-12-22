<?php

test('the home page asks guests to log in', function () {
    $response = $this->get('/');

    $response->assertRedirect('/login');
});

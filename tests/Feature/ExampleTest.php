<?php

it('redirects guests from the root page to tasks', function () {
    $response = $this->get('/');

    $response->assertRedirect('/tasks');
});

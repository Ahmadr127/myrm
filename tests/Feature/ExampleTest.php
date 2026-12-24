<?php

test('the application returns a successful response', function () {
    $this->followingRedirects()
        ->get('/')
        ->assertOk();
});

<?php

test('google authentication routes are registered', function () {
    expect(route('auth.google'))->toContain('/auth/google');
    expect(route('auth.google.callback'))->toContain('/auth/google/callback');
});


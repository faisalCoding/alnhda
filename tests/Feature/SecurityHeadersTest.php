<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('hardens every response the browser receives', function (string $url) {
    $this->get($url)
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy');
})->with([
    'the public site' => fn () => route('welcome'),
    'the privacy policy' => fn () => route('privacy-policy'),
    'the admin panel' => fn () => panelUrl('/admin/login'),
]);

it('turns off the device features the site never asks for', function () {
    $policy = (string) $this->get(route('welcome'))->headers->get('Permissions-Policy');

    expect($policy)
        ->toContain('camera=()')
        ->toContain('microphone=()')
        ->toContain('geolocation=()');
});

it('remembers HTTPS only once a visitor has reached the site over it', function () {
    $this->get(route('welcome'))->assertHeaderMissing('Strict-Transport-Security');

    $this->get(str_replace('http://', 'https://', route('welcome')))
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
});

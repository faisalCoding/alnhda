<?php

use App\Services\HomeFacts;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('loads Tag Manager only from the consent script, never straight away', function () {
    $html = (string) $this->get(route('welcome'))->assertOk()->getContent();

    preg_match_all('/<script\b[^>]*>(.*?)<\/script>/s', $html, $scripts);

    $loaders = array_values(array_filter($scripts[1], fn (string $body): bool => str_contains($body, 'gtm.js')));

    expect($loaders)->toHaveCount(1)
        ->and($loaders[0])->toContain("if (choice() === 'granted')")
        ->and($loaders[0])->toContain('function loadTagManager()');
});

it('drops the noscript Tag Manager frame, which tracks without asking', function () {
    $this->get(route('welcome'))
        ->assertOk()
        ->assertDontSee('googletagmanager.com/ns.html', false);
});

it('offers the visitor an equal choice to accept or refuse', function () {
    $this->get(route('welcome'))
        ->assertOk()
        ->assertSee('id="cookie-consent" hidden', false)
        ->assertSee('data-cookie-accept', false)
        ->assertSee('data-cookie-reject', false)
        ->assertSee('data-cookie-settings', false);
});

it('tells visitors how to exercise their data rights and where to write', function () {
    $this->get(route('privacy-policy'))
        ->assertOk()
        ->assertSee('حقوقك على بياناتك الشخصية')
        ->assertSee('mailto:'.HomeFacts::EMAIL, false)
        ->assertSee('ملفات تعريف الارتباط وأدوات التحليل')
        ->assertSee('خارج المملكة العربية السعودية');
});

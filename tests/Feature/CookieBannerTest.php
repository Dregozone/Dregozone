<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * The cookie banner must be in the first paint. Hidden until Alpine starts, it appeared seconds
 * after the page on a slow phone and became the home page's largest paint (LCP), failing Lighthouse
 * at random. Returning visitors have it removed by an inline script before the first paint.
 */
test('the cookie banner is in the first paint, not waiting for Alpine', function () {
    $html = $this->get(route('home'))->assertOk()->getContent();

    $opening = substr($html, strrpos(strstr($html, 'aria-label="Cookie consent"', true), '<div'), 400);

    expect($opening)->toContain('x-data="cookieConsent()"')
        ->not->toContain('x-cloak');
});

test('an inline script removes the banner straight away for visitors who accepted', function () {
    $html = $this->get(route('home'))->assertOk()->getContent();

    expect($html)->toMatch('#aria-label="Cookie consent".*?</div>\s*</div>\s*<script>\s*try \{\s*if \(localStorage\.getItem\(\'cookie_consent\'\) === \'accepted\'\) \{\s*document\.currentScript\.previousElementSibling\.remove\(\);#s');
});

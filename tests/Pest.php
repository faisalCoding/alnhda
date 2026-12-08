<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// Reading a market file keeps a copy of it. In a test that copy goes to a
// disk that is thrown away, not into the project's own storage.
pest()->beforeEach(fn () => Storage::fake('local'))->in('Feature/Market');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

function panelUrl(string $path = ''): string
{
    return 'http://panel.localhost'.$path;
}

/**
 * Passport signs tokens with a key pair that lives outside the repository;
 * each test run makes its own.
 */
function usePassportTestKeys(): void
{
    $directory = sys_get_temp_dir().'/alnhda-passport-test-keys';

    if (! is_file($directory.'/oauth-private.key')) {
        @mkdir($directory, 0700, true);
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $private);
        file_put_contents($directory.'/oauth-private.key', $private);
        file_put_contents($directory.'/oauth-public.key', openssl_pkey_get_details($key)['key']);
        chmod($directory.'/oauth-private.key', 0600);
        chmod($directory.'/oauth-public.key', 0600);
    }

    Passport::loadKeysFrom($directory);
}

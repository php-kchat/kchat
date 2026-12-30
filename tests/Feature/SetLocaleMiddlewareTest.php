<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class SetLocaleMiddlewareTest extends TestCase
{
    public function test_locale_cookie_is_added_to_binary_file_responses(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'kchat-locale-');
        file_put_contents($file, 'file response');

        try {
            $response = (new SetLocale())->handle(
                Request::create('/download'),
                fn () => new BinaryFileResponse($file)
            );
        } finally {
            unlink($file);
        }

        $this->assertSame('en', $response->headers->get('Content-Language'));
        $this->assertSame('en', $response->headers->getCookies()[0]->getValue());
        $this->assertSame('language', $response->headers->getCookies()[0]->getName());
    }
}

<?php

namespace Tests\Feature\Preview;

use App\Http\Middleware\EnsurePreviewIsLocal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PreviewGuardTest extends TestCase
{
    public function test_mock_01_preview_routes_not_registered_when_mock_is_false(): void
    {
        $this->assertFalse(Route::has('preview.login'));
        $this->assertFalse(Route::has('preview.reset'));

        $this->post('/__preview/login', ['role' => 'admin'])->assertNotFound();
        $this->post('/__preview/reset')->assertNotFound();
    }

    public function test_mock_01_ensure_preview_is_local_aborts_404_outside_local_even_if_mock_true(): void
    {
        config(['ekskulku.mock' => true]);

        $middleware = new EnsurePreviewIsLocal;
        $request = Request::create('/dashboard', 'GET');

        $this->expectException(HttpException::class);

        try {
            $middleware->handle($request, fn () => response('ok'));
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
            throw $e;
        }
    }

    public function test_mock_01_production_with_mock_true_fails_closed_at_boot(): void
    {
        $process = new Process(
            [PHP_BINARY, 'artisan', 'route:list', '--json'],
            base_path(),
            [
                'APP_ENV' => 'production',
                'EKSKULKU_MOCK' => 'true',
                'SESSION_DRIVER' => 'array',
                'CACHE_STORE' => 'array',
            ]
        );
        $process->run();

        $this->assertFalse($process->isSuccessful());
        $output = $process->getOutput().$process->getErrorOutput();
        $this->assertStringContainsString('Preview hanya boleh digunakan secara lokal.', $output);
    }
}

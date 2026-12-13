<?php

namespace Tests\Feature\Preview;

use Symfony\Component\Process\Process;
use Tests\TestCase;

class PreviewFlowTest extends TestCase
{
    public function test_mock_02_preview_auth_role_switch_parent_child_and_reset_in_isolated_local_process(): void
    {
        $script = <<<'PHP'
require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

Illuminate\Support\Facades\Vite::clearResolvedInstance();
$app->instance(Illuminate\Foundation\Vite::class, new class extends Illuminate\Foundation\Vite {
    public function __invoke($entrypoints, $buildDirectory = null)
    {
        return new Illuminate\Support\HtmlString('');
    }
});

$dispatch = function (string $method, string $uri, array $data = [], array $cookies = []) use ($kernel) {
    $request = Illuminate\Http\Request::create($uri, $method, $data, $cookies);
    $response = $kernel->handle($request);
    $nextCookies = $cookies;
    foreach ($response->headers->getCookies() as $cookie) {
        $nextCookies[$cookie->getName()] = $cookie->getValue();
    }
    $kernel->terminate($request, $response);

    return [$response, $request, $nextCookies];
};

// 1. Guest membuka /dashboard -> redirect /login
[$res, , $cookies] = $dispatch('GET', '/dashboard');
assert($res->getStatusCode() === 302 && str_ends_with($res->headers->get('Location'), '/login'), 'Guest must redirect to /login');

// 2. GET /login berhasil (200) tanpa DB
[$res, $reqLogin, $cookies] = $dispatch('GET', '/login', [], $cookies);
assert($res->getStatusCode() === 200, 'GET /login must return 200');
assert(str_contains($res->getContent(), 'MODE PREVIEW LOKAL'), 'Preview banner must appear');
$csrf = $reqLogin->session()->token();

// 3. Login sebagai orang_tua (Orang Tua A) via preview.login
[$res, $req, $cookies] = $dispatch('POST', '/__preview/login', ['role' => 'orang_tua', '_token' => $csrf], $cookies);
assert($res->getStatusCode() === 302 && str_ends_with($res->headers->get('Location'), '/dashboard'), 'Login must redirect to /dashboard');
$sessionId1 = $req->session()->getId();
$csrf = $req->session()->token();

// 4. Dashboard orang_tua menampilkan Siswa A default dan bisa memilih Siswa B
[$res, , $cookies] = $dispatch('GET', '/dashboard', [], $cookies);
assert($res->getStatusCode() === 200, 'Dashboard orang_tua must return 200');
assert(str_contains($res->getContent(), 'Siswa A'), 'Default child Siswa A must appear');

[$res, , $cookies] = $dispatch('POST', '/orang-tua/anak', ['id_siswa' => '2', '_token' => $csrf], $cookies);
assert($res->getStatusCode() === 302, 'Select child must redirect, got ' . $res->getStatusCode());

[$res, $req, $cookies] = $dispatch('GET', '/dashboard', [], $cookies);
assert($req->session()->get('preview.anak_aktif_id') === '2', 'Active child id must be 2');
assert(str_contains($res->getContent(), 'Anak aktif: <strong>Siswa B</strong>'), 'Active child Siswa B must appear');

// 5. Memilih anak milik Orang Tua lain (id_siswa=3) ditolak 403
[$res, , $cookies] = $dispatch('POST', '/orang-tua/anak', ['id_siswa' => '3', '_token' => $csrf], $cookies);
assert($res->getStatusCode() === 403, 'Selecting another parent child must return 403');

// 6. Simulasi overlay dipertahankan saat ganti role, anak_aktif_id dihapus, session ID diregenerasi
$req->session()->put('preview.overlay.test_marker', 'keep-me');
$req->session()->save();

[$res, $req2, $cookies] = $dispatch('POST', '/__preview/login', ['role' => 'siswa', '_token' => $csrf], $cookies);
assert($res->getStatusCode() === 302, 'Role switch must redirect');
assert($req2->session()->getId() !== $sessionId1, 'Session ID must regenerate on role switch');
assert($req2->session()->get('preview.anak_aktif_id') === null, 'Old preview.anak_aktif_id must be forgotten');
assert($req2->session()->get('preview.overlay.test_marker') === 'keep-me', 'Overlay must be preserved on role switch');
assert(($req2->session()->get('preview.viewer')['role'] ?? null) === 'siswa', 'Viewer role must be siswa');
$csrf = $req2->session()->token();

// 7. Role guard: siswa mengakses /akun (khusus admin) -> 403
[$res, , $cookies] = $dispatch('GET', '/akun', [], $cookies);
assert($res->getStatusCode() === 403, 'Siswa accessing /akun must return 403');

// 8. Aksi modul yang belum disimulasikan di P0-02 mengembalikan 503
[$res, , $cookies] = $dispatch('POST', '/pendaftaran', ['id_ekskul' => '1', '_token' => $csrf], $cookies);
assert($res->getStatusCode() === 503, 'Unimplemented P0-03 mutation must return 503');

// 9. preview.reset menghapus overlay & anak_aktif_id
[$res, $req3, $cookies] = $dispatch('POST', '/__preview/reset', ['_token' => $csrf], $cookies);
assert($res->getStatusCode() === 302, 'Reset must redirect');
assert($req3->session()->get('preview.overlay') === null, 'Reset must clear overlay');

// 10. Logout mengakhiri sesi
[$res, $req4, $cookies] = $dispatch('POST', '/logout', ['_token' => $csrf], $cookies);
assert($res->getStatusCode() === 302 && str_ends_with($res->headers->get('Location'), '/login'), 'Logout must redirect to /login');
assert($req4->session()->get('preview.viewer') === null, 'Logout must clear viewer');

echo "PREVIEW_FLOW_OK\n";
PHP;

        $process = new Process(
            [PHP_BINARY, '-d', 'zend.assertions=1', '-d', 'assert.exception=1', '-r', $script],
            base_path(),
            [
                'APP_ENV' => 'local',
                'EKSKULKU_MOCK' => 'true',
                'SESSION_DRIVER' => 'array',
                'CACHE_STORE' => 'array',
                'QUEUE_CONNECTION' => 'sync',
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => ':memory:',
            ]
        );
        $process->run();

        $this->assertTrue(
            $process->isSuccessful(),
            "Preview flow subprocess failed:\nSTDOUT: {$process->getOutput()}\nSTDERR: {$process->getErrorOutput()}"
        );
        $this->assertStringContainsString('PREVIEW_FLOW_OK', $process->getOutput());
    }
}

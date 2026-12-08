<?php

namespace Tests\Feature\Preview;

use App\Support\Preview\PreviewFixture;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PreviewContractTest extends TestCase
{
    public function test_mock_03_preview_and_real_route_registries_match_contract(): void
    {
        $previewRoutes = $this->loadRouteList([
            'APP_ENV' => 'local',
            'EKSKULKU_MOCK' => 'true',
            'SESSION_DRIVER' => 'array',
            'CACHE_STORE' => 'array',
        ]);

        $realRoutes = $this->loadRouteList([
            'APP_ENV' => 'testing',
            'EKSKULKU_MOCK' => 'false',
            'SESSION_DRIVER' => 'array',
            'CACHE_STORE' => 'array',
        ]);

        $this->assertArrayHasKey('preview.login', $previewRoutes);
        $this->assertArrayHasKey('preview.reset', $previewRoutes);
        $this->assertArrayNotHasKey('preview.login', $realRoutes);
        $this->assertArrayNotHasKey('preview.reset', $realRoutes);

        unset($previewRoutes['preview.login'], $previewRoutes['preview.reset']);

        $this->assertSame($realRoutes, $previewRoutes);
    }

    public function test_mock_03_fixture_accounts_children_and_summary_follow_integration_contract(): void
    {
        $accounts = PreviewFixture::accounts();
        $this->assertCount(8, $accounts);

        foreach ($accounts as $account) {
            $this->assertArrayNotHasKey('password', $account);
            $this->assertMatchesRegularExpression('/^[1-9][0-9]*$/', $account['id_user']);
            $this->assertContains($account['role'], ['admin', 'pembina', 'siswa', 'orang_tua']);
        }

        $childrenA = PreviewFixture::childrenForParent('4');
        $this->assertCount(2, $childrenA);
        $this->assertSame('0000000001', $childrenA[0]['nisn']);
        $this->assertSame('0000000002', $childrenA[1]['nisn']);

        $pembinaSummary = PreviewFixture::dashboardSummary('pembina');
        $this->assertNull($pembinaSummary['tagihan_belum_lunas']);

        $adminSummary = PreviewFixture::dashboardSummary('admin');
        $this->assertIsInt($adminSummary['tagihan_belum_lunas']);
    }

    /**
     * @param  array<string, string>  $env
     * @return array<string, array{method: string, uri: string}>
     */
    private function loadRouteList(array $env): array
    {
        $process = new Process(
            [PHP_BINARY, 'artisan', 'route:list', '--json'],
            base_path(),
            $env
        );
        $process->run();

        $this->assertTrue(
            $process->isSuccessful(),
            "route:list failed:\nSTDOUT: {$process->getOutput()}\nSTDERR: {$process->getErrorOutput()}"
        );

        $decoded = json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);
        $mapped = [];

        foreach ($decoded as $route) {
            $name = $route['name'] ?? null;
            if (! is_string($name) || $name === '' || str_starts_with($name, 'generated::')) {
                continue;
            }
            if (in_array($name, ['storage.local', 'storage.local.upload'], true)) {
                continue;
            }
            $mapped[$name] = [
                'method' => $route['method'],
                'uri' => $route['uri'],
            ];
        }

        ksort($mapped);

        return $mapped;
    }
}

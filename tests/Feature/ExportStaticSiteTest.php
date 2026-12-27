<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExportStaticSiteTest extends TestCase
{
    private string $outputDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->outputDir = storage_path('framework/testing/static-export');
        File::deleteDirectory($this->outputDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->outputDir);

        parent::tearDown();
    }

    public function test_it_exports_all_pages_and_snapshots_with_relative_links_and_static_subtitle(): void
    {
        Storage::fake('nadoswap');

        $this->seedSnapshot('20261226-100000-older', 'AlphaSwap', 'alpha-swap', 72);
        $this->seedSnapshot('20261227-100000-newer', 'BetaSwap', 'beta-swap', 88);

        $this->artisan('nadoswap:export-static', ['--output' => $this->outputDir])
            ->assertSuccessful();

        $this->assertFileExists($this->outputDir.'/.nojekyll');
        $this->assertFileExists($this->outputDir.'/favicon.svg');
        $this->assertFileExists($this->outputDir.'/index.html');
        $this->assertFileExists($this->outputDir.'/multi-model-analysis/index.html');
        $this->assertFileExists($this->outputDir.'/issues/index.html');
        $this->assertFileExists($this->outputDir.'/snapshots/index.html');
        $this->assertFileExists($this->outputDir.'/snapshots/20261226-100000-older/index.html');
        $this->assertFileExists($this->outputDir.'/snapshots/20261227-100000-newer/index.html');

        $homeHtml = File::get($this->outputDir.'/index.html');
        $this->assertStringContainsString('href="./favicon.svg"', $homeHtml);
        $this->assertStringContainsString('href="./snapshots/"', $homeHtml);
        $this->assertStringContainsString('href="./repositories/"', $homeHtml);
        $repositoriesHtml = File::get($this->outputDir.'/repositories/index.html');
        $this->assertStringContainsString('href="../multi-model-analysis/"', $repositoriesHtml);
        $this->assertStringContainsString('href="https://github.com/delfinn55/nadoswap"', $repositoriesHtml);
        $this->assertStringContainsString('href="./issues/"', $homeHtml);
        $this->assertStringNotContainsString('http://localhost', $homeHtml);

        $mmaHtml = File::get($this->outputDir.'/multi-model-analysis/index.html');
        $this->assertStringContainsString('href="../favicon.svg"', $mmaHtml);
        $this->assertStringContainsString('href="../snapshots/"', $mmaHtml);
        $this->assertStringContainsString('href="../issues/"', $mmaHtml);
        $this->assertStringContainsString('href="https://github.com/delfinn55/multi-model-analysis"', $mmaHtml);

        $issuesHtml = File::get($this->outputDir.'/issues/index.html');
        $this->assertStringContainsString('href="../favicon.svg"', $issuesHtml);
        $this->assertStringContainsString('href="../snapshots/"', $issuesHtml);
        $this->assertStringContainsString('Избыточная выгрузка данных в публичном API', $issuesHtml);
        $this->assertStringContainsString('../images/issues/mobile-exchange-widget.jpg', $issuesHtml);
        $this->assertStringContainsString('../images/issues/mobile-trust-overview.jpg', $issuesHtml);
        $this->assertFileExists($this->outputDir.'/images/issues/mobile-exchange-widget.jpg');
        $this->assertFileExists($this->outputDir.'/images/issues/mobile-trust-overview.jpg');
        $this->assertStringNotContainsString('http://localhost', $issuesHtml);

        $defaultSnapshotsHtml = File::get($this->outputDir.'/snapshots/index.html');
        $this->assertStringContainsString('Статический архив снимков Nadoswap', $defaultSnapshotsHtml);
        $this->assertStringNotContainsString('App\\Nadoswap\\SnapshotReader', $defaultSnapshotsHtml);
        $this->assertStringContainsString('BetaSwap', $defaultSnapshotsHtml);
        $this->assertStringContainsString('href="../favicon.svg"', $defaultSnapshotsHtml);
        $this->assertStringContainsString('href="./20261226-100000-older/"', $defaultSnapshotsHtml);
        $this->assertStringContainsString('value="./20261227-100000-newer/"', $defaultSnapshotsHtml);
        $this->assertStringNotContainsString('?snapshot=', $defaultSnapshotsHtml);

        $olderSnapshotHtml = File::get($this->outputDir.'/snapshots/20261226-100000-older/index.html');
        $this->assertStringContainsString('AlphaSwap', $olderSnapshotHtml);
        $this->assertStringContainsString('href="../../favicon.svg"', $olderSnapshotHtml);
        $this->assertStringContainsString('href="../20261227-100000-newer/"', $olderSnapshotHtml);
        $this->assertStringContainsString('value="../20261226-100000-older/"', $olderSnapshotHtml);
        $this->assertStringNotContainsString('?snapshot=', $olderSnapshotHtml);
    }

    public function test_local_laravel_snapshots_page_keeps_dynamic_subtitle_and_form(): void
    {
        Storage::fake('nadoswap');

        $this->seedSnapshot('20261227-100000-newer', 'BetaSwap', 'beta-swap', 88);

        $response = $this->get('/snapshots');

        $response->assertOk();
        $response->assertSee('App\\Nadoswap\\SnapshotReader');
        $response->assertDontSee('Статический архив снимков Nadoswap');
        $response->assertSee('BetaSwap');
        $response->assertSee('method="GET"', false);
    }

    public function test_it_rejects_unsafe_output_directory(): void
    {
        $this->artisan('nadoswap:export-static', ['--output' => '.'])
            ->assertFailed();
    }

    private function seedSnapshot(string $snapshotId, string $name, string $slug, int $trustScore): void
    {
        $disk = Storage::disk('nadoswap');

        $disk->put($snapshotId.'/manifest.json', json_encode([
            'snapshot_id' => $snapshotId,
            'mode' => 'catalog',
            'status' => 'complete',
            'complete' => true,
            'exchangers_total' => 1,
            'started_at' => '2026-12-27T10:00:00+00:00',
            'finished_at' => '2026-12-27T10:02:00+00:00',
            'exchangers' => [
                ['slug' => $slug],
            ],
        ], JSON_THROW_ON_ERROR));

        $disk->put($snapshotId.'/exchangers/'.$slug.'/metadata.json', json_encode([
            'id' => 101,
            'name' => $name,
            'slug' => $slug,
        ], JSON_THROW_ON_ERROR));

        $disk->put($snapshotId.'/exchangers/'.$slug.'/profile.json', json_encode([
            'id' => 101,
            'name' => $name,
            'domain_name' => $slug.'.example',
            'trust_score' => $trustScore,
            'trust_tier' => 'A',
            'kyc' => ['label' => 'Без KYC'],
            'refund' => ['label' => 'Возврат'],
            'aml' => ['label' => 'Стандарт'],
        ], JSON_THROW_ON_ERROR));

        $disk->put($snapshotId.'/exchangers/'.$slug.'/trust-signals.json', json_encode([
            'canonical_signals' => [
                'trust_score' => $trustScore,
                'total_reviews_count' => 42,
                'negative_reviews_last_30d' => 0,
                'open_disputes_count' => 0,
            ],
            'score_changes' => [],
        ], JSON_THROW_ON_ERROR));
    }
}

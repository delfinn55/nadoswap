<?php

declare(strict_types=1);

namespace App\Nadoswap;

use App\Http\Controllers\ExchangerSnapshotController;
use App\Http\Controllers\ResearchSessionController;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

class StaticSiteExporter
{
    public function __construct(
        private readonly ExchangerSnapshotController $snapshotController,
    ) {}

    /**
     * Export the application's pages and available snapshots into a self-contained static site directory.
     *
     * @return array{
     *     output_dir: string,
     *     pages: list<string>,
     *     snapshots: list<string>,
     *     total_bytes: int
     * }
     */
    public function export(string $outputDir, string $diskName = 'nadoswap'): array
    {
        $resolvedOutputDir = $this->resolveSafeOutputDir($outputDir);

        File::deleteDirectory($resolvedOutputDir);
        File::ensureDirectoryExists($resolvedOutputDir);

        $pages = [];
        $totalBytes = 0;

        $totalBytes += $this->copyPublicAssets($resolvedOutputDir);
        $totalBytes += $this->writeFile($resolvedOutputDir.'/.nojekyll', '');

        $homeHtml = view('home', [
            'isStaticExport' => true,
            'activeNav' => 'home',
            'navUrls' => $this->navUrls(depth: 0),
        ])->render();
        $totalBytes += $this->writeFile($resolvedOutputDir.'/index.html', $homeHtml);
        $pages[] = 'index.html';

        $research = app(ResearchSessionController::class);
        $sessions = $research->sessions();
        $archiveFiles = [];
        $pages[] = 'sessions/index.html';
        $totalBytes += $this->writeFile($resolvedOutputDir.'/sessions/index.html', view('sessions.index', [
            'activeNav' => 'sessions',
            'sessions' => $sessions,
            'isStaticExport' => true,
            'archive' => './nadoswap-sessions.zip',
            'navUrls' => $this->navUrls(depth: 1),
        ])->render());

        foreach ($sessions as $key => $entry) {
            $messages = $research->messages($key);
            $files = $this->publicSessionFiles($entry, $messages);
            $archiveFiles += $files;
            $totalBytes += $this->writeArchive($resolvedOutputDir."/sessions/{$key}/session-{$key}.zip", $files);

            $page = "sessions/{$key}/index.html";
            $pages[] = $page;
            $totalBytes += $this->writeFile($resolvedOutputDir.'/'.$page, view('sessions.show', [
                'activeNav' => 'sessions',
                'entry' => $entry,
                'messages' => $messages,
                'isStaticExport' => true,
                'archive' => "./session-{$key}.zip",
                'navUrls' => $this->navUrls(depth: 2),
            ])->render());
        }

        $totalBytes += $this->writeArchive($resolvedOutputDir.'/sessions/nadoswap-sessions.zip', $archiveFiles);

        foreach (['repositories', 'multi-model-analysis'] as $view) {
            $page = $view.'/index.html';
            $pages[] = $page;
            $totalBytes += $this->writeFile($resolvedOutputDir.'/'.$page, view($view, [
                'isStaticExport' => true,
                'activeNav' => 'repositories',
                'navUrls' => $this->navUrls(depth: 1),
            ])->render());
        }

        $issuesHtml = view('issues', [
            'isStaticExport' => true,
            'activeNav' => 'issues',
            'navUrls' => $this->navUrls(depth: 1),
        ])->render();
        $totalBytes += $this->writeFile($resolvedOutputDir.'/issues/index.html', $issuesHtml);
        $pages[] = 'issues/index.html';

        $snapshotIds = SnapshotReader::availableSnapshots($diskName)->reverse()->values()->all();

        $defaultData = $this->snapshotController->buildViewData(null, $diskName);
        $defaultSnapshotHtml = view('exchangers.index', array_merge($defaultData, [
            'isStaticExport' => true,
            'activeNav' => 'snapshots',
            'navUrls' => $this->navUrls(depth: 1),
            'snapshotUrls' => $this->snapshotUrls($snapshotIds, prefix: './'),
        ]))->render();
        $totalBytes += $this->writeFile($resolvedOutputDir.'/snapshots/index.html', $defaultSnapshotHtml);
        $pages[] = 'snapshots/index.html';

        foreach ($snapshotIds as $snapshotId) {
            $snapshotData = $this->snapshotController->buildViewData($snapshotId, $diskName);
            $snapshotHtml = view('exchangers.index', array_merge($snapshotData, [
                'isStaticExport' => true,
                'activeNav' => 'snapshots',
                'navUrls' => $this->navUrls(depth: 2),
                'snapshotUrls' => $this->snapshotUrls($snapshotIds, prefix: '../'),
            ]))->render();

            $relativePath = 'snapshots/'.$snapshotId.'/index.html';
            $totalBytes += $this->writeFile($resolvedOutputDir.'/'.$relativePath, $snapshotHtml);
            $pages[] = $relativePath;
        }

        return [
            'output_dir' => $resolvedOutputDir,
            'pages' => $pages,
            'snapshots' => $snapshotIds,
            'total_bytes' => $totalBytes,
        ];
    }

    /**
     * @return array{
     *     favicon: string,
     *     assets_prefix: string,
     *     home: string,
     *     snapshots: string,
     *     repositories: string,
     *     multi_model_analysis: string,
     *     sessions: string,
     *     issues: string
     * }
     */
    private function navUrls(int $depth): array
    {
        $rootPrefix = $depth === 0 ? './' : str_repeat('../', $depth);

        return [
            'favicon' => $rootPrefix.'favicon.svg',
            'assets_prefix' => $rootPrefix,
            'home' => $rootPrefix,
            'snapshots' => $rootPrefix.'snapshots/',
            'repositories' => $rootPrefix.'repositories/',
            'multi_model_analysis' => $rootPrefix.'multi-model-analysis/',
            'sessions' => $rootPrefix.'sessions/',
            'issues' => $rootPrefix.'issues/',
        ];
    }

    /**
     * @param  list<string>  $snapshotIds
     * @return array<string, string>
     */
    private function snapshotUrls(array $snapshotIds, string $prefix): array
    {
        $urls = [];

        foreach ($snapshotIds as $snapshotId) {
            $urls[$snapshotId] = $prefix.rawurlencode($snapshotId).'/';
        }

        return $urls;
    }

    /** Build downloads exclusively from the public dialogue shown on the page. */
    private function publicSessionFiles(array $entry, array $messages): array
    {
        $name = $entry['source'].'/'.$entry['id'];
        $markdown = "# {$entry['title']}\n\n{$entry['source']} · {$entry['date']} · {$entry['id']}\n";
        $jsonl = '';
        foreach ($messages as $message) {
            if ($message['part']) {
                $markdown .= "\n## {$message['part']}\n";
            }
            $author = $message['role'] === 'user' ? 'Пользователь' : $entry['source'];
            $markdown .= "\n### {$author}\n\n{$message['text']}\n";
            $jsonl .= json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
        }

        return [$name.'.md' => $markdown, $name.'.jsonl' => $jsonl];
    }

    /** @param array<string, string> $files */
    private function writeArchive(string $path, array $files): int
    {
        File::ensureDirectoryExists(dirname($path));
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Не удалось создать архив {$path}");
        }

        foreach ($files as $name => $contents) {
            // A fixed timestamp keeps unchanged archives stable across exports.
            if (! $zip->addFromString($name, $contents) || ! $zip->setMtimeName($name, 946684800)) {
                throw new RuntimeException("Не удалось добавить {$name} в архив {$path}");
            }
        }
        if (! $zip->close()) {
            throw new RuntimeException("Не удалось сохранить архив {$path}");
        }

        return (int) File::size($path);
    }

    private function copyPublicAssets(string $outputDir): int
    {
        $bytes = 0;

        foreach (['favicon.svg', 'robots.txt'] as $asset) {
            $source = public_path($asset);
            if (File::isFile($source)) {
                $target = $outputDir.'/'.$asset;
                File::copy($source, $target);
                $bytes += (int) File::size($target);
            }
        }

        $imagesDir = public_path('images');
        if (File::isDirectory($imagesDir)) {
            File::copyDirectory($imagesDir, $outputDir.'/images');
            foreach (File::allFiles($outputDir.'/images') as $file) {
                $bytes += $file->getSize();
            }
        }

        return $bytes;
    }

    private function writeFile(string $path, string $contents): int
    {
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $contents);

        return strlen($contents);
    }

    private function resolveSafeOutputDir(string $outputDir): string
    {
        $trimmed = trim($outputDir);
        if ($trimmed === '' || $trimmed === '.' || $trimmed === '/' || $trimmed === './') {
            throw new InvalidArgumentException('Недопустимый каталог вывода для статического экспорта.');
        }

        $isAbsolute = str_starts_with($trimmed, '/') || (strlen($trimmed) >= 3 && $trimmed[1] === ':');
        $resolved = $isAbsolute ? rtrim($trimmed, '/') : rtrim(base_path($trimmed), '/');

        if ($resolved === '' || $resolved === '/' || $resolved === rtrim(base_path(), '/')) {
            throw new InvalidArgumentException('Каталог вывода не может совпадать с корнем проекта или файловой системы.');
        }

        return $resolved;
    }
}

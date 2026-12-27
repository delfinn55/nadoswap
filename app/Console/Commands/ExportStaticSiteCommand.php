<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Nadoswap\StaticSiteExporter;
use Illuminate\Console\Command;
use Throwable;

class ExportStaticSiteCommand extends Command
{
    protected $signature = 'nadoswap:export-static
        {--output=dist : Каталог для сохранения статического сайта (относительно корня проекта или абсолютный путь)}';

    protected $description = 'Экспортировать страницы и локальные снимки в статический HTML для публикации на GitHub Pages.';

    public function handle(StaticSiteExporter $exporter): int
    {
        $output = $this->option('output');
        $outputDir = is_string($output) && trim($output) !== '' ? trim($output) : 'dist';

        try {
            $result = $exporter->export($outputDir);
        } catch (Throwable $e) {
            $this->error('Ошибка статического экспорта: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Статический сайт собран: '.$result['output_dir']);
        $this->line(sprintf(
            'Страниц: %d | Снимков: %d | Общий размер: %s',
            count($result['pages']),
            count($result['snapshots']),
            $this->formatBytes($result['total_bytes']),
        ));

        foreach ($result['pages'] as $page) {
            $this->line('  - '.$page);
        }

        return self::SUCCESS;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 2, '.', '').' MB';
        }

        return number_format($bytes / 1024, 1, '.', '').' KB';
    }
}

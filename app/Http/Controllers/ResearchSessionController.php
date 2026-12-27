<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ResearchSessionController extends Controller
{
    public function index(): View
    {
        return view('sessions.index', ['sessions' => $this->sessions(), 'archive' => $this->archiveUrl('all')]);
    }

    public function show(string $key): View
    {
        $entry = $this->sessions()[$key] ?? abort(404);

        return view('sessions.show', [
            'entry' => $entry,
            'messages' => $this->messages($key),
            'archive' => $this->archiveUrl($key),
        ]);
    }

    public function sessions(): array
    {
        return json_decode(file_get_contents(resource_path('data/sessions/index.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function messages(string $key): array
    {
        abort_unless(isset($this->sessions()[$key]), 404);

        return json_decode(file_get_contents(resource_path("data/sessions/{$key}.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    private function archivePath(string $key): string
    {
        $name = $key === 'all' ? 'all' : ($this->sessions()[$key]['id'] ?? abort(404));

        return storage_path("app/private/nado-sessions/{$name}.zip");
    }

    private function archiveUrl(string $key): ?string
    {
        // Raw harness logs are private and must never enter the static export.
        if (! app()->isLocal() || ! in_array(request()->getHost(), ['localhost', '127.0.0.1', '[::1]'], true)
            || ! is_file($this->archivePath($key))) {
            return null;
        }

        return route('research.archive', $key);
    }

    public function download(string $key): BinaryFileResponse
    {
        abort_unless($this->archiveUrl($key) && in_array(request()->header('Sec-Fetch-Site'), [null, 'none', 'same-origin'], true), 404);

        return response()->download($this->archivePath($key), $key === 'all' ? 'nadoswap-sessions.zip' : basename($this->archivePath($key)), [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}

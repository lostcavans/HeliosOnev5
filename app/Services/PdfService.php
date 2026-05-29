<?php

namespace App\Services;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

class PdfService
{
    public function stream(string $view, array $data = [], string $filename = 'documento.pdf'): Response
    {
        $html = view()->exists($view)
            ? view($view, $data)->render()
            : $this->fallbackHtml($view, $data);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    public function save(string $view, array $data, string $path): string
    {
        $dir = dirname($path);

        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $html = view()->exists($view)
            ? view($view, $data)->render()
            : $this->fallbackHtml($view, $data);

        file_put_contents($path, $html);

        return $path;
    }

    private function fallbackHtml(string $view, array $data): string
    {
        return '<!doctype html><html><head><meta charset="utf-8"><title>Helios One</title>'
            . '<style>body{font-family:Arial,sans-serif;margin:32px;color:#111827}pre{white-space:pre-wrap;background:#f3f4f6;padding:16px;border-radius:8px}</style>'
            . '</head><body><h1>Helios One v4</h1><p>Documento gerado pela view: <strong>'
            . e($view)
            . '</strong></p><pre>'
            . e(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            . '</pre></body></html>';
    }
}

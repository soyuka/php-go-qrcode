<?php

/**
 * QR Code Generator Single Controller
 * * This file implements a single-action controller using Symfony HttpFoundation and Twig.
 * It handles the creation of QR codes via the native 'gen_qrcode' extension.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

class QrController
{
    private Environment $twig;
    private string $uploadDir;
    private string $outputDir;

    public function __construct()
    {
        // 1. Initialize Twig
        $loader = new ArrayLoader([
            'index.html' => $this->getTemplate(),
        ]);
        $this->twig = new Environment($loader, [
            'cache' => false,
            'debug' => true,
        ]);

        // 2. Setup Directories
        $this->uploadDir = __DIR__ . '/uploads';
        $this->outputDir = __DIR__ . '/generated';

        $this->ensureDirectoryExists($this->uploadDir);
        $this->ensureDirectoryExists($this->outputDir);
    }

    public function handle(Request $request): Response
    {
        // Extension Check
        if (!function_exists('gen_qrcode')) {
            error_log('CRITICAL: gen_qrcode extension is not loaded.');
            return new Response('Extension "gen_qrcode" not loaded.', 500);
        }

        $defaults = [
            'text'   => 'https://symfony.com',
            'finder' => 'square',
            'data'   => 'square',
            'fg'     => '#000000',
            'bg'     => '#FFFFFF',
            'logo'   => '',
        ];

        $generatedImage = null;
        $duration = null;
        $error = null;
        
        // Merge defaults with request data (POST takes precedence)
        $data = array_merge($defaults, $request->request->all());

        if ($request->isMethod('POST')) {
            try {
                $result = $this->processGeneration($request, $data);
                $generatedImage = $result['data_uri'];
                $duration = $result['duration'];
            } catch (\Exception $e) {
                $error = $e->getMessage();
                error_log("ERROR: " . $e->getMessage());
            }
        }

        $content = $this->twig->render('index.html', [
            'data'           => $data,
            'generatedImage' => $generatedImage,
            'duration'       => $duration,
            'error'          => $error,
        ]);

        return new Response($content);
    }

    /**
     * @return array{data_uri: string, duration: float}
     */
    private function processGeneration(Request $request, array &$data): array
    {
        // Handle Logo Upload via HttpFoundation
        /** @var UploadedFile|null $logoFile */
        $logoFile = $request->files->get('logo');
        $logoPath = '';

        if ($logoFile && $logoFile->isValid()) {
            $filename = uniqid('logo_') . '_' . $logoFile->getClientOriginalName();
            $file = $logoFile->move($this->uploadDir, $filename);
            $logoPath = $file->getPathname();
            error_log("INFO: Logo uploaded to {$logoPath}");
        }

        // Map Options for Extension
        $options = [
            'finder' => $data['finder'],
            'data'   => $data['data'],
            'fg'     => $data['fg'],
            'bg'     => $data['bg'],
        ];

        if ($logoPath) {
            $options['logo'] = $logoPath;
        }

        error_log("INFO: Generating QR with options: " . json_encode($options));

        $start = microtime(true);
        // Returns binary string directly
        $rawImage = gen_qrcode($data['text'], $options);
        $end = microtime(true);
        
        $duration = $end - $start;

        if ($rawImage === null || $rawImage === '') {
            throw new \RuntimeException("Native generation returned empty result.");
        }

        error_log(sprintf("INFO: Generated in %.4f seconds", $duration));

        return [
            'data_uri' => 'data:image/png;base64,' . base64_encode($rawImage),
            'duration' => $duration
        ];
    }

    private function ensureDirectoryExists(string $path): void
    {
        if (!is_dir($path) && !mkdir($path, 0755, true) && !is_dir($path)) {
            throw new \RuntimeException(sprintf('Directory "%s" was not created', $path));
        }
    }

    private function getTemplate(): string
    {
        return <<<'TWIG'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP + Go QR Code Generator</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script type="module">
        import * as Turbo from 'https://esm.sh/@hotwired/turbo@8.0.2';
        Turbo.start();
    </script>
    <script>
        // Debounce utility to prevent input focus loss and server flooding
        let debounceTimer;
        function debouncedSubmit(form) {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                form.requestSubmit();
            }, 500);
        }
    </script>
    <style>
        .color-input-wrapper { display: flex; align-items: center; gap: 0.5rem; }
        input[type="color"] { border: none; width: 40px; height: 40px; cursor: pointer; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen py-10">
    <div class="max-w-5xl mx-auto px-4">
        <header class="mb-10 text-center">
            <h1 class="text-3xl font-bold text-gray-800">QR Code Generator</h1>
            <p class="text-gray-600 mt-2">PHP go Extension (Streamed)</p>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <div class="bg-white p-6 rounded-lg shadow-md">
                <form action="/" method="post" enctype="multipart/form-data" data-turbo-frame="qr_preview">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Content</label>
                        <input type="text" name="text" value="{{ data.text }}" 
                               class="w-full border-gray-300 rounded-md shadow-sm p-2 border focus:ring-blue-500 focus:border-blue-500"
                               oninput="debouncedSubmit(this.form)">
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Finder Shape</label>
                            <select name="finder" onchange="this.form.requestSubmit()"
                                    class="w-full border-gray-300 rounded-md shadow-sm p-2 border">
                                <option value="square" {{ data.finder == 'square' ? 'selected' : '' }}>Square</option>
                                <option value="circle" {{ data.finder == 'circle' ? 'selected' : '' }}>Circle</option>
                                <option value="goutte" {{ data.finder == 'goutte' ? 'selected' : '' }}>Droplet</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Data Shape</label>
                            <select name="data" onchange="this.form.requestSubmit()"
                                    class="w-full border-gray-300 rounded-md shadow-sm p-2 border">
                                <option value="square" {{ data.data == 'square' ? 'selected' : '' }}>Square</option>
                                <option value="circle" {{ data.data == 'circle' ? 'selected' : '' }}>Circle</option>
                                <option value="star" {{ data.data == 'star' ? 'selected' : '' }}>Star</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Foreground</label>
                            <div class="color-input-wrapper">
                                <input type="color" name="fg" value="{{ data.fg }}" oninput="debouncedSubmit(this.form)">
                                <span class="text-xs text-gray-500">{{ data.fg }}</span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Background</label>
                            <div class="color-input-wrapper">
                                <input type="color" name="bg" value="{{ data.bg }}" oninput="debouncedSubmit(this.form)">
                                <span class="text-xs text-gray-500">{{ data.bg }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Logo</label>
                        <input type="file" name="logo" class="block w-full text-sm text-gray-500
                            file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0
                            file:text-sm file:font-semibold file:bg-blue-50 text-blue-700 hover:file:bg-blue-100"
                            onchange="this.form.requestSubmit()">
                    </div>
                </form>
            </div>

            <div class="bg-gray-50 p-6 rounded-lg shadow-inner flex items-center justify-center border-2 border-dashed border-gray-300">
                <turbo-frame id="qr_preview" class="w-full h-full flex flex-col items-center justify-center">
                    {% if generatedImage %}
                        <div class="text-center">
                            <img src="{{ generatedImage }}" alt="QR Code" class="max-w-full shadow-lg rounded-lg border border-gray-200">
                            <div class="mt-4 text-sm text-gray-500">
                                <span class="text-xs text-gray-400">({{ "%.4f"|format(duration) }}s)</span>
                            </div>
                        </div>
                    {% elseif error %}
                        <div class="text-red-500 font-semibold p-4 bg-red-50 rounded">{{ error }}</div>
                    {% else %}
                        <div class="text-gray-400 text-center">
                            <p>Adjust settings to generate QR</p>
                            <script>document.addEventListener('DOMContentLoaded', () => document.querySelector('form').requestSubmit());</script>
                        </div>
                    {% endif %}
                </turbo-frame>
            </div>
        </div>
    </div>
</body>
</html>
TWIG;
    }
}

$request = Request::createFromGlobals();
$controller = new QrController();
$response = $controller->handle($request);
$response->send();

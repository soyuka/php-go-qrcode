<?php

namespace Tests\Benchmark;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Color\Color;
use HeroQR\Core\QRCodeGenerator;

class QrCodeBench
{
    private string $logoPath;
    private string $outDir;
    private string $nativeOut;
    private string $endroidOut;
    private string $heroQrOut;

    public function __construct()
    {
        // Locate the logo from our Tests directory
        $this->logoPath = __DIR__ . '/../../Tests/logo.png';
        
        // Create a build directory for output to ensure we measure I/O too
        $this->outDir = __DIR__ . '/../../build/bench_out';
        if (!is_dir($this->outDir)) {
            mkdir($this->outDir, 0777, true);
        }

        $this->nativeOut = $this->outDir . '/native.png';
        $this->endroidOut = $this->outDir . '/endroid.png';
        $this->heroQrOut = $this->outDir . '/heroqr'; // HeroQR appends extension automatically

        // Verify environment
        if (!function_exists('gen_qrcode')) {
            throw new \RuntimeException("Extension not loaded! Run with ./frankenphp php-cli");
        }
        if (!file_exists($this->logoPath)) {
            // Fallback for benchmark if specific logo missing, creates a dummy one
            $this->createDummyLogo($this->logoPath);
        }
    }

    private function createDummyLogo($path): void
    {
        $im = imagecreatetruecolor(200, 200);
        $red = imagecolorallocate($im, 255, 0, 0);
        imagefill($im, 0, 0, $red);
        imagepng($im, $path);
        imagedestroy($im);
    }

    /**
     * Benchmarking our Go Native Extension.
     * We use full features: Custom Shapes + Logo + Colors.
     * Updated to handle binary stream return.
     * @Revs(50)
     * @Iterations(5)
     */
    public function benchNativeExtension(): void
    {
        $options = [
            'finder' => 'goutte',   // Complex shape calculation
            'data'   => 'star',     // Complex shape calculation
            'logo'   => $this->logoPath,
            'fg'     => '#1d1d1d',
            'bg'     => '#FFFFFF',
        ];
        
        // 1. Generate (Stream)
        $data = gen_qrcode('https://php.net/benchmark/native', $options);
        
        // 2. Write to disk to be fair with other libs that are doing I/O
        if ($data !== null) {
            file_put_contents($this->nativeOut, $data);
        }
    }

    /**
     * Benchmarking Endroid (Pure PHP).
     * We try to match parameters as closely as possible (Logo, High Quality, PNG).
     * Adjusted for v5+ Builder syntax.
     * @Revs(50)
     * @Iterations(5)
     */
    public function benchEndroidPurePHP(): void
    {
        $result = (new Builder(
            writer: new PngWriter(),
            writerOptions: [],
            validateResult: false,
            data: 'https://php.net/benchmark/php',
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Quartile, // Match our Q default
            size: 660,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            logoPath: $this->logoPath,
            logoResizeToWidth: 132, // ~20% of 660
            foregroundColor: new Color(29, 29, 29),
            backgroundColor: new Color(255, 255, 255)
        ))->build();

        $result->saveToFile($this->endroidOut);
    }

    /**
     * Benchmarking HeroQR (Pure PHP).
     * Using S4-M4-C4 settings (Diamond shape, custom markers/cursors) + Logo.
     * @Revs(50)
     * @Iterations(5)
     */
    public function benchHeroQRPurePHP(): void
    {
        $generator = new QRCodeGenerator();
        $qr = $generator
            ->setData('https://php.net/benchmark/heroqr')
            ->setSize(660)
            ->setMargin(10)
            ->setBackgroundColor('#FFFFFF')
            ->setColor('#1d1d1d')
            ->setLogo($this->logoPath, 100) // HeroQR logo sizing
            ->generate('png', [
                'Shape'  => 'S4',
                'Marker' => 'M4',
                'Cursor' => 'C4'
            ]);

        // HeroQR automatically adds the extension, so we use the base path
        $qr->saveTo($this->heroQrOut);
    }
}

<?php

namespace Tests;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\DataProvider;

class QrCodeTest extends TestCase
{
    public static function styleProvider(): array
    {
        return [
            // 1. Classic (Defaults)
            [
                'https://php.net', 
                'style_classic.png', 
                [
                    'logo'   => __DIR__ . '/logo.png',
                ] 
            ],
            // 2. Modern (Circle/Square, Fashion Logo, Custom Colors)
            [
                'https://php.net', 
                'style_modern.png', 
                [
                    'finder' => 'circle',
                    'data'   => 'square',
                    'logo'   => __DIR__ . '/logo.png',
                    'fg'     => '#1d1d1d', // Dark Grey
                    'bg'     => '#f5f5f5', // Light Grey
                ]
            ],
            // 3. Elegant (Droplet/Circle, Main Logo)
            [
                'https://php.net', 
                'style_elegant.png', 
                [
                    'finder' => 'goutte', // or 'droplet'
                    'data'   => 'circle',
                    'logo'   => __DIR__ . '/logo.png',
                ]
            ],
             // 4. Red & White (Droplet/Star, Fragrance Logo)
             [
                'https://php.net', 
                'style_red.png', 
                [
                    'finder' => 'goutte',
                    'data'   => 'star',
                    'logo'   => __DIR__ . '/logo.png',
                    'fg'     => '#FF0000',
                    'bg'     => '#FFFFFF',
                ]
            ],
            // 5. Square Big Finder (Classic look but bold corners)
            [
                'https://php.net',
                'style_bold_square.png',
                [
                    'finder' => 'square',
                    'data'   => 'circle',
                    'fg'     => '#000000',
                    'logo'   => __DIR__ . '/logo.png',
                ]
            ]
        ];
    }

    #[Test]
    #[DataProvider('styleProvider')]
    public function testGenQrcode(string $content, string $filename, array $options): void
    {
        if (!function_exists('gen_qrcode')) {
            $this->markTestSkipped('Function gen_qrcode not found - extension outdated?');
        }

        $outputPath = __DIR__ . '/' . $filename;

        // Validate logo existence if provided in test options
        if (isset($options['logo']) && !file_exists($options['logo'])) {
            $this->markTestSkipped("Logo file not found: " . $options['logo']);
        }

        // The new single function API returns binary string instead of writing to file
        $result = gen_qrcode($content, $options);

        // Assert we got valid binary data
        $this->assertNotNull($result, "Failed generating styled QR: returned null");
        $this->assertIsString($result, "Expected binary string output");
        $this->assertNotEmpty($result, "Returned empty binary string");

        // Manually save to file to match previous test behavior
        file_put_contents($outputPath, $result);

        $this->assertFileExists($outputPath);

        // Optional: Uncomment to clean up
        // if (file_exists($outputPath)) unlink($outputPath);
    }
}

<?php

namespace Tests\Feature;

use App\Services\Ocr\ReceiptParser;
use App\Services\Ocr\TesseractOcrProvider;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Measures the real Tesseract provider and the receipt parser on synthetic Arabic
 * receipts with known values. This records what OCR actually returns; it does not
 * require every field to be read correctly. The user reviews every scan before saving,
 * and a scan with a missing field is flagged as partial in the review dialog.
 *
 * Set MASROOF_OCR_REPORT to a file path to write the per-field JSON report.
 * Skipped when Tesseract or its Arabic model is not installed.
 */
#[Group('ocr-real')]
class RealOcrMeasurementTest extends TestCase
{
    private const FIELDS = ['merchant', 'date', 'currency', 'total_decimal'];

    public function test_measures_real_tesseract_on_synthetic_arabic_receipts(): void
    {
        $languages = Process::run(['tesseract', '--list-langs']);
        if (! $languages->successful() || ! preg_match('/^ara$/m', $languages->output())) {
            $this->markTestSkipped('Tesseract with the Arabic model is not installed.');
        }

        $directory = base_path('tests/Fixtures/receipts');
        /** @var array{expected: array<string, string>, variants: list<array{file: string, digits: string, photo: bool, device_scale_factor: int}>} $manifest */
        $manifest = json_decode((string) file_get_contents("$directory/expected.json"), true, flags: JSON_THROW_ON_ERROR);
        $expected = $manifest['expected'];
        $provider = new TesseractOcrProvider;
        $parser = new ReceiptParser;

        $results = [];
        foreach ($manifest['variants'] as $variant) {
            $path = "$directory/{$variant['file']}";
            $started = hrtime(true);
            $text = $provider->recognize($path, 'image/png');
            $elapsedMs = (int) round((hrtime(true) - $started) / 1e6);

            $this->assertNotSame('', trim($text), "Tesseract returned no text for {$variant['file']}");

            // USD is deliberately not the receipt's currency: a currency the parser
            // fails to read shows up as a mismatch instead of matching by accident.
            $fields = $parser->parse($text, 'USD');

            $perField = [];
            foreach (self::FIELDS as $field) {
                $actual = $fields[$field];
                $perField[$field] = [
                    'expected' => $expected[$field],
                    'actual' => $actual,
                    'status' => $actual === null ? 'missing' : ($actual === $expected[$field] ? 'match' : 'mismatch'),
                ];
            }

            // The review dialog shows its "partial" notice whenever confidence < 1,
            // which is exactly when merchant, total or date is missing.
            $missingCore = $fields['merchant'] === null || $fields['total'] === null || $fields['date'] === null;
            $this->assertSame($missingCore, $fields['confidence'] < 1);

            $results[] = $variant + [
                'elapsed_ms' => $elapsedMs,
                'confidence' => $fields['confidence'],
                'review_notice_shown' => $fields['confidence'] < 1,
                'fields' => $perField,
                'raw_text' => mb_substr($text, 0, 2000),
            ];
        }

        $summary = [];
        foreach (self::FIELDS as $field) {
            $summary[$field] = count(array_filter($results, fn ($r) => $r['fields'][$field]['status'] === 'match')).'/'.count($results);
        }

        $report = getenv('MASROOF_OCR_REPORT');
        if (is_string($report) && $report !== '') {
            $version = Process::run(['tesseract', '--version']);
            file_put_contents($report, json_encode([
                'schema' => 'masroof-ocr-measurement-v1',
                'revision' => getenv('GITHUB_SHA') ?: null,
                'head_revision' => getenv('MASROOF_HEAD_SHA') ?: null,
                'ocr' => [
                    'provider' => $provider->name(),
                    'version' => strtok(trim($version->output().$version->errorOutput()), "\n"),
                    'languages' => 'ara+eng',
                    'page_segmentation_mode' => 4,
                ],
                'parser_fallback_currency' => 'USD',
                'expected' => $expected,
                'matches' => $summary,
                'receipts' => $results,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
        }
    }
}

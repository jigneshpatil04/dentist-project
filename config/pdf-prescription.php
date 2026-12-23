<?php
/**
 * Lumina Dental Studio - Pure-PHP Digital Prescription PDF Generator
 * Generates valid, multi-page-capable A4 PDF 1.4 documents without external libraries.
 */

declare(strict_types=1);

class PrescriptionPdfBuilder
{
    private float $pageWidth = 595.28;
    private float $pageHeight = 841.89;
    private array $pages = [];
    private string $currentStream = '';
    private float $cursorY = 40.0; // Top-down Y coordinate in pt

    public function __construct()
    {
        $this->newPage();
    }

    public function newPage(): void
    {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
        }
        $this->currentStream = '';
        $this->cursorY = 42.0;
    }

    public function getCursorY(): float
    {
        return $this->cursorY;
    }

    public function setCursorY(float $y): void
    {
        $this->cursorY = $y;
    }

    public function ensureSpace(float $neededHeight): bool
    {
        if ($this->cursorY + $neededHeight > $this->pageHeight - 55.0) {
            $this->newPage();
            return true;
        }
        return false;
    }

    private function pdfY(float $topY): float
    {
        return $this->pageHeight - $topY;
    }

    public static function sanitizeText(string $text): string
    {
        $replacements = [
            "\r\n" => ' ',
            "\r" => ' ',
            "\n" => ' ',
            "\t" => ' ',
            '–' => '-',
            '—' => '-',
            '’' => "'",
            '‘' => "'",
            '“' => '"',
            '”' => '"',
            '•' => '*',
            '·' => '-',
            '→' => '->',
            '₹' => 'Rs.',
            '®' => '(R)',
            '✓' => '[OK]',
        ];
        $clean = strtr($text, $replacements);
        $clean = preg_replace('/[^\x20-\x7E]/', '', $clean) ?? '';
        return trim($clean);
    }

    private static function escapePdfString(string $text): string
    {
        $clean = self::sanitizeText($text);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
    }

    public static function wrapText(string $text, int $maxChars): array
    {
        $clean = self::sanitizeText($text);
        if ($clean === '') {
            return [];
        }
        $wrapped = wordwrap($clean, max(8, $maxChars), "\n", true);
        return explode("\n", $wrapped);
    }

    public function drawFilledRect(float $x, float $topY, float $w, float $h, float $r, float $g, float $b): void
    {
        $y = $this->pdfY($topY + $h);
        $this->currentStream .= sprintf(
            "q %.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f Q\n",
            $r,
            $g,
            $b,
            $x,
            $y,
            $w,
            $h
        );
    }

    public function drawStrokedRect(
        float $x,
        float $topY,
        float $w,
        float $h,
        float $r = 0.85,
        float $g = 0.84,
        float $b = 0.80,
        float $lineWidth = 0.75,
        ?array $fillRgb = null
    ): void {
        $y = $this->pdfY($topY + $h);
        if ($fillRgb !== null) {
            $this->currentStream .= sprintf(
                "q %.3F %.3F %.3F rg %.3F %.3F %.3F RG %.2F w %.2F %.2F %.2F %.2F re B Q\n",
                $fillRgb[0],
                $fillRgb[1],
                $fillRgb[2],
                $r,
                $g,
                $b,
                $lineWidth,
                $x,
                $y,
                $w,
                $h
            );
            return;
        }
        $this->currentStream .= sprintf(
            "q %.3F %.3F %.3F RG %.2F w %.2F %.2F %.2F %.2F re S Q\n",
            $r,
            $g,
            $b,
            $lineWidth,
            $x,
            $y,
            $w,
            $h
        );
    }

    public function drawLine(float $x1, float $topY1, float $x2, float $topY2, float $r = 0.85, float $g = 0.84, float $b = 0.80, float $lineWidth = 0.75): void
    {
        $this->currentStream .= sprintf(
            "q %.3F %.3F %.3F RG %.2F w %.2F %.2F m %.2F %.2F l S Q\n",
            $r,
            $g,
            $b,
            $lineWidth,
            $x1,
            $this->pdfY($topY1),
            $x2,
            $this->pdfY($topY2)
        );
    }

    public function drawText(
        float $x,
        float $topY,
        string $text,
        float $size = 10.0,
        bool $bold = false,
        array $rgb = [0.11, 0.14, 0.15]
    ): void {
        $font = $bold ? 'F2' : 'F1';
        $escaped = self::escapePdfString($text);
        $this->currentStream .= sprintf(
            "q %.3F %.3F %.3F rg BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET Q\n",
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $font,
            $size,
            $x,
            $this->pdfY($topY),
            $escaped
        );
    }

    public function output(): string
    {
        $allPages = $this->pages;
        if ($this->currentStream !== '') {
            $allPages[] = $this->currentStream;
        }

        $objects = [];
        // 1: Catalog, 2: Pages, 3: Font Regular, 4: Font Bold
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $pageObjIds = [];
        $nextId = 5;
        foreach ($allPages as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
            $objects[$pageId] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>",
                $this->pageWidth,
                $this->pageHeight,
                $contentId
            );
            $pageObjIds[] = $pageId;
        }

        $kids = implode(' ', array_map(static fn(int $id): string => $id . ' 0 R', $pageObjIds));
        $objects[2] = "<< /Type /Pages /Kids [ {$kids} ] /Count " . count($pageObjIds) . " >>";

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}

/**
 * Generates a formatted dental prescription PDF file and returns its file path and filename.
 *
 * @return array{ok:bool, path:string, filename:string, detail?:string}
 */
function generate_prescription_pdf(array $rxData, array $clinic): array
{
    if (!is_dir(PRESCRIPTIONS_DIR)) {
        mkdir(PRESCRIPTIONS_DIR, 0775, true);
    }

    $margin = 36.0;
    $contentWidth = 595.28 - ($margin * 2); // 523.28

    $pdf = new PrescriptionPdfBuilder();

    // 1. Clinic Header Banner
    $clinicContact = trim((string) ($clinic['address'] ?? '')) . ', ' . trim((string) ($clinic['city_state'] ?? '')) . '  |  Tel: ' . trim((string) ($clinic['phone'] ?? ''));
    $contactLines = array_slice(explode("\n", wordwrap($clinicContact, 95, "\n")), 0, 2);
    $bannerHeight = count($contactLines) > 1 ? 78 : 68;
    $pdf->drawFilledRect($margin, 24, $contentWidth, $bannerHeight, 0.059, 0.239, 0.243);
    $pdf->drawFilledRect($margin, 24 + $bannerHeight, $contentWidth, 3.5, 0.784, 0.624, 0.396);

    $pdf->drawText($margin + 16, 46, (string) ($clinic['name'] ?? "Dr. Ketan's Advanced Dental Clinic"), 16.5, true, [1, 1, 1]);
    $pdf->drawText($margin + 16, 62, (string) ($clinic['tagline'] ?? 'Calm, Precision Dentistry'), 9.2, false, [0.90, 0.94, 0.94]);
    foreach ($contactLines as $cIdx => $cLine) {
        $pdf->drawText($margin + 16, 76 + ($cIdx * 11), $cLine, 8.2, false, [0.85, 0.90, 0.90]);
    }

    // 2. Document Title & Metadata
    $pdf->drawText($margin, 122, 'DIGITAL DENTAL PRESCRIPTION (Rx)', 13.5, true, [0.059, 0.239, 0.243]);
    $metaRight = 'Rx ID: ' . ($rxData['rx_id'] ?? '') . '   |   Ref: ' . ($rxData['reference_code'] ?? '') . '   |   Date: ' . ($rxData['date'] ?? date('Y-m-d'));
    $pdf->drawText($margin, 137, $metaRight, 9, false, [0.35, 0.40, 0.42]);

    // 3. Patient & Treatment Summary Card
    $boxTop = 148.0;
    $boxHeight = 76.0;
    $toothNote = trim((string) ($rxData['tooth_notes'] ?? ''));
    if ($toothNote !== '') {
        $boxHeight = 92.0;
    }
    $pdf->drawStrokedRect($margin, $boxTop, $contentWidth, $boxHeight, 0.84, 0.82, 0.77, 0.8, [0.985, 0.976, 0.960]);

    $col1X = $margin + 12;
    $col2X = $margin + 275;

    $pdf->drawText($col1X, $boxTop + 18, 'Patient Name:', 8.5, true, [0.38, 0.43, 0.45]);
    $pdf->drawText($col1X + 75, $boxTop + 18, (string) ($rxData['patient_name'] ?? 'Patient'), 10, true);

    $pdf->drawText($col2X, $boxTop + 18, 'WhatsApp / Phone:', 8.5, true, [0.38, 0.43, 0.45]);
    $pdf->drawText($col2X + 92, $boxTop + 18, (string) ($rxData['phone_display'] ?? $rxData['phone'] ?? ''), 9.5, false);

    $pdf->drawText($col1X, $boxTop + 37, 'Category:', 8.5, true, [0.38, 0.43, 0.45]);
    $pdf->drawText($col1X + 75, $boxTop + 37, (string) ($rxData['category_name'] ?? 'Dental Treatment'), 9.5, true, [0.059, 0.239, 0.243]);

    $pdf->drawText($col2X, $boxTop + 37, 'Attending Doctor:', 8.5, true, [0.38, 0.43, 0.45]);
    $pdf->drawText($col2X + 92, $boxTop + 37, (string) ($rxData['doctor'] ?? 'Dentist'), 9.5, false);

    $pdf->drawText($col1X, $boxTop + 56, 'Treatment Status:', 8.5, true, [0.38, 0.43, 0.45]);
    $pdf->drawText($col1X + 75, $boxTop + 56, (string) ($rxData['status'] ?? 'Completed'), 9.5, false);

    $followUp = trim((string) ($rxData['follow_up_date'] ?? ''));
    $pdf->drawText($col2X, $boxTop + 56, 'Next Follow-Up:', 8.5, true, [0.38, 0.43, 0.45]);
    $pdf->drawText($col2X + 92, $boxTop + 56, $followUp !== '' ? $followUp : 'As advised', 9.5, false);

    if ($toothNote !== '') {
        $pdf->drawText($col1X, $boxTop + 76, 'Tooth / Case:', 8.5, true, [0.38, 0.43, 0.45]);
        $pdf->drawText($col1X + 75, $boxTop + 76, substr(PrescriptionPdfBuilder::sanitizeText($toothNote), 0, 82), 9, false);
    }

    $pdf->setCursorY($boxTop + $boxHeight + 18.0);

    // 4. Prescribed Medicines Table
    $pdf->drawText($margin, $pdf->getCursorY(), 'Rx  PRESCRIBED MEDICINES', 11.5, true, [0.059, 0.239, 0.243]);
    $pdf->setCursorY($pdf->getCursorY() + 8.0);

    $drawTableHeader = static function (PrescriptionPdfBuilder $doc) use ($margin, $contentWidth): void {
        $top = $doc->getCursorY();
        $doc->drawFilledRect($margin, $top, $contentWidth, 24, 0.059, 0.239, 0.243);
        $doc->drawText($margin + 8, $top + 15.5, '#', 8.5, true, [1, 1, 1]);
        $doc->drawText($margin + 28, $top + 15.5, 'Medicine Name & Notes', 8.5, true, [1, 1, 1]);
        $doc->drawText($margin + 245, $top + 15.5, 'Dosage', 8.5, true, [1, 1, 1]);
        $doc->drawText($margin + 322, $top + 15.5, 'Timing / Frequency', 8.5, true, [1, 1, 1]);
        $doc->drawText($margin + 455, $top + 15.5, 'Duration', 8.5, true, [1, 1, 1]);
        $doc->setCursorY($top + 24.0);
    };

    $drawTableHeader($pdf);

    $medicines = $rxData['medicines'] ?? [];
    if (empty($medicines)) {
        $top = $pdf->getCursorY();
        $pdf->drawStrokedRect($margin, $top, $contentWidth, 30, 0.86, 0.85, 0.82, 0.6, [1, 1, 1]);
        $pdf->drawText($margin + 12, $top + 19, 'No medicines prescribed - follow post-treatment care instructions below.', 9.5, false, [0.35, 0.40, 0.42]);
        $pdf->setCursorY($top + 30.0);
    } else {
        foreach ($medicines as $idx => $med) {
            $nameLines = PrescriptionPdfBuilder::wrapText((string) ($med['name'] ?? ''), 38);
            $noteText = trim((string) ($med['notes'] ?? ''));
            $noteLines = $noteText !== '' ? PrescriptionPdfBuilder::wrapText('Note: ' . $noteText, 42) : [];
            $dosageLines = PrescriptionPdfBuilder::wrapText((string) ($med['dosage'] ?? ''), 13);
            $timingLines = PrescriptionPdfBuilder::wrapText((string) ($med['timing'] ?? ''), 23);
            $durLines = PrescriptionPdfBuilder::wrapText((string) ($med['duration'] ?? ''), 12);

            $leftCount = count($nameLines) + count($noteLines);
            $maxLines = max(1, $leftCount, count($dosageLines), count($timingLines), count($durLines));
            $rowHeight = max(28.0, 12.0 + ($maxLines * 12.5));

            if ($pdf->ensureSpace($rowHeight + 12.0)) {
                $drawTableHeader($pdf);
            }

            $top = $pdf->getCursorY();
            $bg = ($idx % 2 === 1) ? [0.976, 0.972, 0.960] : [1.0, 1.0, 1.0];
            $pdf->drawStrokedRect($margin, $top, $contentWidth, $rowHeight, 0.87, 0.86, 0.83, 0.6, $bg);

            $pdf->drawText($margin + 8, $top + 16, (string) ($idx + 1), 9, true, [0.059, 0.239, 0.243]);

            $lineY = $top + 16.0;
            foreach ($nameLines as $nl) {
                $pdf->drawText($margin + 28, $lineY, $nl, 9.2, true);
                $lineY += 12.0;
            }
            foreach ($noteLines as $nt) {
                $pdf->drawText($margin + 28, $lineY, $nt, 8.2, false, [0.40, 0.45, 0.47]);
                $lineY += 11.5;
            }

            $dY = $top + 16.0;
            foreach ($dosageLines as $dl) {
                $pdf->drawText($margin + 245, $dY, $dl, 8.8, false);
                $dY += 12.0;
            }

            $tY = $top + 16.0;
            foreach ($timingLines as $tl) {
                $pdf->drawText($margin + 322, $tY, $tl, 8.8, false);
                $tY += 12.0;
            }

            $uY = $top + 16.0;
            foreach ($durLines as $ul) {
                $pdf->drawText($margin + 455, $uY, $ul, 8.8, true);
                $uY += 12.0;
            }

            $pdf->setCursorY($top + $rowHeight);
        }
    }

    // 5. Post-Treatment Care & Instructions Box
    $instructions = trim((string) ($rxData['instructions'] ?? ''));
    if ($instructions !== '') {
        $careLines = PrescriptionPdfBuilder::wrapText($instructions, 92);
        $careHeight = 32.0 + (count($careLines) * 13.0);
        $pdf->ensureSpace($careHeight + 70.0);

        $pdf->setCursorY($pdf->getCursorY() + 18.0);
        $top = $pdf->getCursorY();
        $pdf->drawStrokedRect($margin, $top, $contentWidth, $careHeight, 0.78, 0.86, 0.82, 0.8, [0.945, 0.980, 0.962]);
        $pdf->drawText($margin + 12, $top + 17, 'POST-TREATMENT CARE & DOCTOR ADVICE', 9.2, true, [0.059, 0.239, 0.243]);

        $cY = $top + 33.0;
        foreach ($careLines as $cl) {
            $pdf->drawText($margin + 12, $cY, $cl, 9.0, false, [0.16, 0.20, 0.22]);
            $cY += 13.0;
        }
        $pdf->setCursorY($top + $careHeight);
    }

    // 6. Signature & Footer
    $pdf->ensureSpace(75.0);
    $sigTop = max($pdf->getCursorY() + 26.0, 725.0);
    $pdf->drawLine($margin, $sigTop, $margin + $contentWidth, $sigTop, 0.84, 0.82, 0.77, 0.8);

    $pdf->drawText($margin, $sigTop + 18, 'Emergency Dental Helpline: ' . (string) ($clinic['emergency_phone'] ?? $clinic['phone'] ?? ''), 8.8, false, [0.35, 0.40, 0.42]);
    $pdf->drawText($margin, $sigTop + 33, "Digital prescription generated via Dr. Ketan's Advanced Dental Clinic Staff Portal.", 8.2, false, [0.48, 0.52, 0.54]);

    $pdf->drawText($margin + 330, $sigTop + 18, (string) ($rxData['doctor'] ?? 'Attending Dentist'), 10, true, [0.059, 0.239, 0.243]);
    $pdf->drawText($margin + 330, $sigTop + 33, 'Authorized Digital Signature', 8.2, false, [0.48, 0.52, 0.54]);

    $safeRef = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($rxData['reference_code'] ?? 'RX')) ?: 'RX';
    $safePatient = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($rxData['patient_name'] ?? 'Patient'));
    $safePatient = trim((string) preg_replace('/_+/', '_', (string) $safePatient), '_');
    if ($safePatient === '') {
        $safePatient = 'Patient';
    }
    $filename = "Prescription_{$safeRef}_{$safePatient}.pdf";
    $filePath = PRESCRIPTIONS_DIR . DIRECTORY_SEPARATOR . $filename;

    $bytes = file_put_contents($filePath, $pdf->output(), LOCK_EX);
    if ($bytes === false) {
        return ['ok' => false, 'path' => '', 'filename' => '', 'detail' => 'Could not write prescription PDF file.'];
    }

    return ['ok' => true, 'path' => $filePath, 'filename' => $filename];
}

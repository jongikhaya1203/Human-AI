<?php
declare(strict_types=1);

namespace HumanAI\Support;

/**
 * Lightweight .docx parser that does NOT require PHPWord.
 *
 * Extracts headings and paragraphs from word/document.xml. If PHPWord is
 * installed (Composer), the methods here still work — PHPWord is reserved
 * for future write-back operations.
 *
 * Returns a structure:
 *   ['paragraphs' => [['level'=>int|null,'style'=>string,'text'=>string], ...]]
 */
final class DocxParser
{
    public static function parse(string $path): array
    {
        if (!is_file($path)) {
            throw new \RuntimeException("File not found: {$path}");
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Could not open .docx (not a zip).');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) {
            throw new \RuntimeException('word/document.xml not found inside .docx');
        }

        // Strip the default namespace so XPath is simpler.
        $xmlNorm = preg_replace('/xmlns="[^"]+"/', '', $xml, 1);
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadXML($xmlNorm ?? $xml);
        libxml_clear_errors();

        $xp = new \DOMXPath($doc);
        $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $paragraphs = [];
        /** @var \DOMNodeList<\DOMElement> $ps */
        $ps = $xp->query('//w:p');
        foreach ($ps as $p) {
            $styleEl = $xp->query('.//w:pStyle', $p)->item(0);
            $style = $styleEl instanceof \DOMElement ? ($styleEl->getAttribute('w:val') ?: '') : '';
            $textParts = [];
            foreach ($xp->query('.//w:t', $p) as $t) {
                $textParts[] = $t->textContent;
            }
            $text = trim(implode('', $textParts));
            if ($text === '' && $style === '') {
                continue;
            }
            $paragraphs[] = [
                'style' => $style,
                'level' => self::headingLevelFromStyle($style),
                'text'  => $text,
            ];
        }
        return ['paragraphs' => $paragraphs];
    }

    public static function headings(array $structure): array
    {
        $out = [];
        foreach ($structure['paragraphs'] ?? [] as $p) {
            if ($p['level'] !== null) {
                $out[] = ['level' => $p['level'], 'text' => $p['text']];
            }
        }
        return $out;
    }

    private static function headingLevelFromStyle(string $style): ?int
    {
        if ($style === '') {
            return null;
        }
        // Common patterns: "Heading1".."Heading9", "Title" (treated as level 0), "Subtitle"
        if (preg_match('/^Heading(\d+)$/i', $style, $m)) {
            return max(1, min(9, (int) $m[1]));
        }
        if (strcasecmp($style, 'Title') === 0) {
            return 0;
        }
        return null;
    }
}

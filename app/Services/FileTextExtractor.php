<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use Throwable;
use ZipArchive;

class FileTextExtractor
{
    public const MAX_CHARS = 500000;

    private const MAX_XML_BYTES = 20 * 1024 * 1024;

    private const WORD_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    public function extract(UploadedFile $file): string
    {
        $path = $file->getRealPath();

        $text = match (strtolower($file->getClientOriginalExtension())) {
            'txt'   => $this->fromTxt($path),
            'pdf'   => $this->fromPdf($path),
            'docx'  => $this->fromDocx($path),
            default => $this->fail('Only PDF, DOCX and TXT files are supported.'),
        };

        $text = $this->clean($text);

        if ($text === '') {
            $this->fail('No readable text was found in this file. Scanned or image-only PDFs are not supported.');
        }

        if (mb_strlen($text) > self::MAX_CHARS) {
            $this->fail('This file has too much text. Please split it into smaller files.');
        }

        return $text;
    }

    private function fromTxt(string $path): string
    {
        $raw = (string) file_get_contents($path);

        // Windows Notepad kabhi UTF-16 mein save karta hai
        if (str_starts_with($raw, "\xFF\xFE")) {
            return mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
        }

        if (str_starts_with($raw, "\xFE\xFF")) {
            return mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
        }

        // Binary file ka naam .txt rakh diya gaya ho
        if (str_contains($raw, "\0")) {
            $this->fail('This does not look like a text file.');
        }

        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }

        return mb_check_encoding($raw, 'UTF-8')
            ? $raw
            : mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
    }

    private function fromPdf(string $path): string
    {
        try {
            $config = new Config();
            $config->setRetainImageContent(false); // images memory bohat leti hain

            return (new Parser([], $config))->parseFile($path)->getText();
        } catch (Throwable $e) {
            report($e);
            $this->fail('This PDF could not be read. It may be damaged or password protected.');
        }
    }

    private function fromDocx(string $path): string
    {
        $broken = 'This Word file could not be read. Please save it again as .docx.';
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            $this->fail($broken);
        }

        $info = $zip->statName('word/document.xml');

        if ($info === false) {
            $zip->close();
            $this->fail($broken);
        }

        // Chhoti zip ke andar bohat bari file (zip bomb) se bachao
        if ($info['size'] > self::MAX_XML_BYTES) {
            $zip->close();
            $this->fail('This file has too much text. Please split it into smaller files.');
        }

        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $xml !== '' && $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            $this->fail($broken);
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::WORD_NS);

        $text = '';

        foreach ($xpath->query('//w:p | //w:t | //w:r/w:tab | //w:r/w:br') as $node) {
            $text .= match ($node->localName) {
                'p'     => "\n\n",
                't'     => $node->textContent,
                'tab'   => ' ',
                'br'    => "\n",
                default => '',
            };
        }

        return $text;
    }

    private function clean(string $text): string
    {
        $text = mb_scrub($text, 'UTF-8'); // kharab bytes MySQL mein save nahi hote
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text);
        $text = preg_replace("/\n[ \t]*(\n[ \t]*)+/", "\n\n", $text);

        return trim($text);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
<?php
/**
 * iCareDonate — Automated Punctuation & Flex-Gap Audit Script
 * tests/audit_punctuation.php
 *
 * Scans frontend HTML/JS and action PHP files for:
 *   1. Flex containers with `gap:` splitting inline text + <span> + punctuation
 *   2. Static HTML visible text (outside <script>/<style>) with spaces before ! or ?
 *
 * Read-only audit script; does not modify files.
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$dirs = [$root . '/frontend', $root . '/actions'];
$findings = [];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) continue;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($it as $file) {
        if (!$file->isFile()) continue;
        $ext = strtolower($file->getExtension());
        if (!in_array($ext, ['html', 'php', 'js'], true)) continue;
        $path = str_replace('\\', '/', $file->getPathname());
        if (str_contains($path, '/vendor/') || str_contains($path, '/archived/')) continue;

        $content = file_get_contents($file->getPathname());
        if ($content === false) continue;

        if ($ext === 'html') {
            $htmlOnly = preg_replace('/<(script|style)\b[^>]*>[\s\S]*?<\/\1>/i', '', $content) ?? $content;

            // 1. Flex-gap splitting inline text and punctuation (direct child text after </span>)
            if (preg_match_all('/display:\s*flex[^>]*gap:[^>]*>[\s\S]{0,400}?<\/span>\s*[!?,.:;](?!\s*<\/span>)/i', $htmlOnly, $fm, PREG_OFFSET_CAPTURE)) {
                foreach ($fm[0] as $hit) {
                    $ln = substr_count(substr($htmlOnly, 0, $hit[1]), "\n") + 1;
                    $findings[] = "{$path}:{$ln} [FLEX_GAP_PUNCTUATION]";
                }
            }

            // 2. Visible HTML text spacing before ! or ?
            $lines = explode("\n", $htmlOnly);
            foreach ($lines as $idx => $line) {
                $ln = $idx + 1;
                if (preg_match_all('/>([^<]+)</', $line, $hm)) {
                    foreach ($hm[1] as $txt) {
                        if (preg_match('/[A-Za-z0-9)\"\']\s+[!?](?:\s|$)/', $txt)) {
                            $findings[] = "{$path}:{$ln} [HTML_PUNCT_SPACE] " . trim($txt);
                        }
                    }
                }
            }
        }
    }
}

echo "Punctuation & flex-gap audit complete. Findings: " . count($findings) . PHP_EOL;
foreach ($findings as $f) {
    echo "  - {$f}" . PHP_EOL;
}
exit(count($findings) > 0 ? 1 : 0);

<?php

declare(strict_types=1);

namespace Professor;

/**
 * A tiny, dependency-free Markdown renderer for lesson and analysis prose.
 *
 * It supports the subset the artifacts actually use: headings, paragraphs,
 * bold/italic, inline code, fenced code blocks, unordered and ordered lists,
 * blockquotes, and links. Everything is HTML-escaped before formatting is
 * applied, so artifact text can never inject markup into a page.
 */
final class Markdown
{
    public static function render(string $markdown): string
    {
        $markdown = str_replace("\r\n", "\n", $markdown);
        $lines = explode("\n", $markdown);
        $html = [];
        $listType = null; // 'ul' | 'ol' | null
        $inCode = false;
        $codeBuffer = [];
        $paragraph = [];

        $flushParagraph = static function () use (&$paragraph, &$html): void {
            if ($paragraph !== []) {
                $html[] = '<p>' . self::inline(implode(' ', $paragraph)) . '</p>';
                $paragraph = [];
            }
        };
        $closeList = static function () use (&$listType, &$html): void {
            if ($listType !== null) {
                $html[] = '</' . $listType . '>';
                $listType = null;
            }
        };

        foreach ($lines as $line) {
            if (preg_match('/^```/', $line)) {
                if ($inCode) {
                    $html[] = '<pre><code>' . self::esc(implode("\n", $codeBuffer)) . '</code></pre>';
                    $codeBuffer = [];
                    $inCode = false;
                } else {
                    $flushParagraph();
                    $closeList();
                    $inCode = true;
                }
                continue;
            }
            if ($inCode) {
                $codeBuffer[] = $line;
                continue;
            }

            $trimmed = trim($line);
            if ($trimmed === '') {
                $flushParagraph();
                $closeList();
                continue;
            }

            if (preg_match('/^(#{1,6})\s+(.*)$/', $trimmed, $m)) {
                $flushParagraph();
                $closeList();
                $level = strlen($m[1]);
                $html[] = "<h{$level}>" . self::inline($m[2]) . "</h{$level}>";
                continue;
            }

            if (preg_match('/^>\s?(.*)$/', $trimmed, $m)) {
                $flushParagraph();
                $closeList();
                $html[] = '<blockquote>' . self::inline($m[1]) . '</blockquote>';
                continue;
            }

            if (preg_match('/^[-*]\s+(.*)$/', $trimmed, $m)) {
                $flushParagraph();
                if ($listType !== 'ul') {
                    $closeList();
                    $html[] = '<ul>';
                    $listType = 'ul';
                }
                $html[] = '<li>' . self::inline($m[1]) . '</li>';
                continue;
            }

            if (preg_match('/^\d+\.\s+(.*)$/', $trimmed, $m)) {
                $flushParagraph();
                if ($listType !== 'ol') {
                    $closeList();
                    $html[] = '<ol>';
                    $listType = 'ol';
                }
                $html[] = '<li>' . self::inline($m[1]) . '</li>';
                continue;
            }

            $paragraph[] = $trimmed;
        }

        if ($inCode) {
            $html[] = '<pre><code>' . self::esc(implode("\n", $codeBuffer)) . '</code></pre>';
        }
        $flushParagraph();
        $closeList();

        return implode("\n", $html);
    }

    private static function inline(string $text): string
    {
        $text = self::esc($text);
        // Inline code first, so its contents are not further formatted.
        $text = preg_replace_callback('/`([^`]+)`/', static fn (array $m): string => '<code>' . $m[1] . '</code>', $text) ?? $text;
        $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text) ?? $text;
        $text = preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/', '<em>$1</em>', $text) ?? $text;
        // Links [text](url) — only http(s) and relative paths.
        $text = preg_replace_callback(
            '/\[([^\]]+)\]\(([^)]+)\)/',
            static function (array $m): string {
                $url = $m[2];
                if (!preg_match('#^(https?://|/|\./|\.\./|#)#', $url)) {
                    return $m[1];
                }
                return '<a href="' . $url . '" rel="noopener">' . $m[1] . '</a>';
            },
            $text
        ) ?? $text;
        return $text;
    }

    private static function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

<?php

declare(strict_types=1);

namespace Professor;

/**
 * Minimal server-rendered view layer.
 *
 * Templates are plain PHP files under templates/, rendered inside a shared
 * layout. No template engine, no build step — the same simple-hosting posture
 * as the rest of the app. A single View instance carries the base path so every
 * generated link works whether the app is served from a domain root or a cPanel
 * subdirectory.
 */
final class View
{
    public function __construct(
        private readonly string $basePath,
        private readonly string $appName,
        private readonly string $assetVersion,
        private readonly string $csrfToken
    ) {
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function csrfToken(): string
    {
        return $this->csrfToken;
    }

    public function appName(): string
    {
        return $this->appName;
    }

    /** Build an in-app URL from query parameters. */
    public function url(array $params = []): string
    {
        $query = http_build_query(array_filter($params, static fn ($v): bool => $v !== null && $v !== ''));
        return $this->basePath . '/' . ($query === '' ? '' : '?' . $query);
    }

    public function asset(string $path): string
    {
        return $this->basePath . '/' . ltrim($path, '/') . '?v=' . $this->assetVersion;
    }

    /** Render a template inside the layout and return the full HTML document. */
    public function page(string $title, string $template, array $data = []): string
    {
        $body = $this->partial($template, $data);
        return $this->partial('layout', [
            'title' => $title,
            'body' => $body,
        ] + $data);
    }

    /** Render a template fragment and return it as a string. */
    public function partial(string $template, array $data = []): string
    {
        $file = APP_ROOT . '/templates/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Template not found: {$template}");
        }
        $data['view'] = $this;
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}

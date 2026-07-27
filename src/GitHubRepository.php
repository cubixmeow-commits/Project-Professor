<?php

declare(strict_types=1);

namespace Professor;

final class GitHubRepository
{
    public static function parseUrl(string $url): array
    {
        $url = trim($url);
        if (!preg_match('~^https://github\.com/([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+?)(?:\.git)?/?$~i', $url, $matches)) {
            throw new \InvalidArgumentException('Enter a public GitHub repository URL such as https://github.com/owner/repository.');
        }

        return ['owner' => $matches[1], 'repository' => $matches[2]];
    }

    public function fetch(string $url): array
    {
        ['owner' => $owner, 'repository' => $repository] = self::parseUrl($url);
        $repo = $this->request("https://api.github.com/repos/{$owner}/{$repository}");
        $languages = $this->request((string) $repo['languages_url']);
        $branch = $this->request("https://api.github.com/repos/{$owner}/{$repository}/branches/" . rawurlencode((string) $repo['default_branch']));

        return [
            'owner' => (string) $repo['owner']['login'],
            'repository' => (string) $repo['name'],
            'github_url' => (string) $repo['html_url'],
            'description' => $repo['description'] ?? null,
            'default_branch' => (string) $repo['default_branch'],
            'analyzed_commit' => (string) $branch['commit']['sha'],
            'primary_language' => $repo['language'] ?? null,
            'languages' => array_keys($languages),
            'license_name' => $repo['license']['name'] ?? null,
            'repository_size_kb' => (int) $repo['size'],
            'stars' => (int) $repo['stargazers_count'],
        ];
    }

    private function request(string $url): array
    {
        $curl = curl_init($url);
        if ($curl === false) {
            throw new \RuntimeException('Unable to contact GitHub.');
        }

        $headers = ['Accept: application/vnd.github+json', 'X-GitHub-Api-Version: 2022-11-28'];
        $token = Config::get('GITHUB_TOKEN');
        if ($token !== null && $token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => 'Project-Professor/1.0',
        ]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);

        if ($body === false || $error !== '') {
            throw new \RuntimeException('GitHub could not be reached. Please try again.');
        }
        if ($status === 404) {
            throw new \RuntimeException('That public GitHub repository could not be found.');
        }
        if ($status === 403 || $status === 429) {
            throw new \RuntimeException('GitHub rate-limited this request. Add a GitHub token or try again later.');
        }
        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException('GitHub returned an unexpected response (' . $status . ').');
        }

        $data = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new \RuntimeException('GitHub returned invalid repository data.');
        }
        return $data;
    }
}

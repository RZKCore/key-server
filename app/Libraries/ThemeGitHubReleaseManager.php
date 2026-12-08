<?php

namespace App\Libraries;

use RuntimeException;
use Throwable;

class ThemeGitHubReleaseManager
{
    private const MAX_BYTES = 100 * 1024 * 1024;

    public function configured(): bool
    {
        return trim((string) env('KEYSERVER_THEME_GITHUB_TOKEN', '')) !== '';
    }

    /** @return array{tag:string,version:string,name:string,asset_url:string,size:int,digest:string,notes:string,prerelease:bool} */
    public function latest(): array
    {
        return $this->latestFor('RZKCore', 'dooplay_by_rzkcore', 'dooplay-');
    }

    public function latestFor(string $owner, string $repository, string $prefix): array
    {
        if (! preg_match('/^[A-Za-z0-9-]{1,39}$/D', $owner) || ! preg_match('/^[A-Za-z0-9._-]{1,100}$/D', $repository)
            || ! preg_match('/^[A-Za-z0-9._-]{1,80}$/D', $prefix)) {
            throw new RuntimeException(lang('Admin.theme.githubPackageInvalid'));
        }
        return $this->latestAsset('https://api.github.com/repos/' . rawurlencode($owner) . '/' . rawurlencode($repository), $owner, $repository, $prefix);
    }

    /** @return array{tag:string,version:string,name:string,asset_url:string,size:int,digest:string,notes:string,prerelease:bool} */
    public function latestCompanion(): array
    {
        return $this->latestFor('RZKCore', 'dooplay_by_rzkcore', 'rzk-dooplay-companion-');
    }

    private function latestAsset(string $api, string $owner, string $repository, string $prefix): array
    {
        $releases = $this->request($api . '/releases?per_page=30');
        if (! is_array($releases)) {
            throw new RuntimeException(lang('Admin.theme.githubInvalidResponse'));
        }

        $found = [];
        foreach ($releases as $release) {
            if (! is_array($release) || ($release['draft'] ?? true) || ! is_string($release['tag_name'] ?? null)) {
                continue;
            }
            $tag = $release['tag_name'];
            if (! preg_match('/^v?\d+\.\d+\.\d+(?:-[A-Za-z0-9.-]+)?$/D', $tag)) {
                continue;
            }
            $version = ltrim($tag, 'vV');
            $expected = $prefix . $version . '.zip';
            foreach (is_array($release['assets'] ?? null) ? $release['assets'] : [] as $asset) {
                if (! is_array($asset) || ($asset['name'] ?? '') !== $expected || ! is_string($asset['url'] ?? null)) {
                    continue;
                }
                $size = (int) ($asset['size'] ?? 0);
                if ($size < 1 || $size > self::MAX_BYTES || ! $this->isOfficialApiUrl($asset['url'], $owner, $repository)) {
                    continue;
                }
                $found[] = [
                    'tag' => $tag,
                    'version' => $version,
                    'name' => is_string($release['name'] ?? null) ? $release['name'] : $tag,
                    'asset_url' => $asset['url'],
                    'size' => $size,
                    'digest' => is_string($asset['digest'] ?? null) ? $asset['digest'] : '',
                    'notes' => is_string($release['body'] ?? null) ? mb_substr($release['body'], 0, 20000) : '',
                    'prerelease' => (bool) ($release['prerelease'] ?? false),
                    'owner' => $owner,
                    'repository' => $repository,
                ];
                break;
            }
        }

        if ($found === []) {
            throw new RuntimeException(lang('Admin.theme.githubNoRelease'));
        }
        usort($found, static fn (array $a, array $b): int => version_compare($b['version'], $a['version']));
        return $found[0];
    }

    public function download(array $release): string
    {
        if (! isset($release['asset_url'], $release['size'], $release['version'], $release['digest'])
            || ! $this->isOfficialApiUrl((string) $release['asset_url'], (string) ($release['owner'] ?? 'RZKCore'), (string) ($release['repository'] ?? 'dooplay_by_rzkcore'))) {
            throw new RuntimeException(lang('Admin.theme.githubPackageInvalid'));
        }

        $redirect = $this->request((string) $release['asset_url'], 'application/octet-stream', true);
        $status = $redirect['status'];
        if ($status === 200 && is_string($redirect['body'])) {
            $body = $redirect['body'];
        } elseif (in_array($status, [301, 302, 303, 307, 308], true) && is_string($redirect['location'])) {
            $parts = parse_url($redirect['location']);
            $host = strtolower((string) ($parts['host'] ?? ''));
            if (strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
                || ! preg_match('/(?:^|\.)githubusercontent\.com$/D', $host)
                || isset($parts['user']) || isset($parts['pass'])) {
                throw new RuntimeException(lang('Admin.theme.githubPackageInvalid'));
            }
            $body = $this->downloadSignedUrl($redirect['location'], (int) $release['size']);
        } else {
            throw new RuntimeException(lang('Admin.theme.githubDownloadFailed'));
        }

        if (strlen($body) !== (int) $release['size'] || strlen($body) > self::MAX_BYTES) {
            throw new RuntimeException(lang('Admin.theme.githubSizeMismatch'));
        }
        if (preg_match('/^sha256:([a-f0-9]{64})$/i', (string) $release['digest'], $match)
            && ! hash_equals(strtolower($match[1]), hash('sha256', $body))) {
            throw new RuntimeException(lang('Admin.theme.githubDigestMismatch'));
        }

        $directory = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'github';
        if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException(lang('Admin.theme.githubTempFailed'));
        }
        $path = tempnam($directory, 'theme-');
        if ($path === false || file_put_contents($path, $body, LOCK_EX) !== strlen($body)) {
            if (is_string($path)) {
                @unlink($path);
            }
            throw new RuntimeException(lang('Admin.theme.githubTempFailed'));
        }
        @chmod($path, 0600);
        return $path;
    }

    public function downloadCompanion(array $release): string
    {
        return $this->download($release);
    }

    private function request(string $url, string $accept = 'application/vnd.github+json', bool $details = false): ?array
    {
        $token = trim((string) env('KEYSERVER_THEME_GITHUB_TOKEN', ''));
        if ($token === '') {
            throw new RuntimeException(lang('Admin.theme.githubTokenMissing'));
        }
        try {
            $response = service('curlrequest')->get($url, [
                'headers' => [
                    'Accept' => $accept,
                    'Authorization' => 'Bearer ' . $token,
                    'User-Agent' => 'RZKCore-KeyServer',
                    'X-GitHub-Api-Version' => '2022-11-28',
                ],
                'connect_timeout' => 10,
                'timeout' => 30,
                'http_errors' => false,
                'allow_redirects' => false,
            ]);
        } catch (Throwable $exception) {
            log_message('error', 'Falha ao consultar Release privada do produto: {type}', ['type' => get_class($exception)]);
            throw new RuntimeException(lang('Admin.theme.githubConnectionFailed'));
        }

        $status = $response->getStatusCode();
        if ($details) {
            return [
                'status' => $status,
                'body' => $status === 200 ? $response->getBody() : null,
                'location' => $response->getHeaderLine('Location') ?: null,
            ];
        }
        if ($status !== 200) {
            throw new RuntimeException(match ($status) {
                401, 403 => lang('Admin.theme.githubTokenRejected'),
                404 => lang('Admin.theme.githubRepositoryUnavailable'),
                429 => lang('Admin.theme.githubRateLimited'),
                default => lang('Admin.theme.githubHttp', [$status]),
            });
        }
        $body = $response->getBody();
        if (strlen($body) > 2 * 1024 * 1024) {
            throw new RuntimeException(lang('Admin.theme.githubInvalidResponse'));
        }
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function downloadSignedUrl(string $url, int $expectedSize): string
    {
        if (! function_exists('curl_init')) {
            throw new RuntimeException(lang('Admin.theme.githubCurlMissing'));
        }
        $headers = [];
        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException(lang('Admin.theme.githubDownloadFailed'));
        }
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_HTTPHEADER => ['Accept: application/octet-stream'],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_NOPROGRESS => false,
            CURLOPT_PROGRESSFUNCTION => static fn ($handle, float $total, float $downloaded): int => ($total > self::MAX_BYTES || $downloaded > self::MAX_BYTES || $downloaded > $expectedSize) ? 1 : 0,
        ]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if (! is_string($body) || $status !== 200) {
            throw new RuntimeException(lang('Admin.theme.githubDownloadFailed'));
        }
        return $body;
    }

    private function isOfficialApiUrl(string $url, string $owner, string $repository): bool
    {
        $parts = parse_url($url);
        return is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && strtolower((string) ($parts['host'] ?? '')) === 'api.github.com'
            && preg_match('~^/repos/' . preg_quote($owner, '~') . '/' . preg_quote($repository, '~') . '/releases/assets/\d+$~Di', (string) ($parts['path'] ?? '')) === 1
            && ! isset($parts['user'])
            && ! isset($parts['pass'])
            && ! isset($parts['query'])
            && ! isset($parts['fragment']);
    }
}

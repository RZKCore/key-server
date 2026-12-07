<?php

namespace App\Libraries;

use RuntimeException;
use Throwable;

class GitHubReleaseManager
{
    private const API_URL = 'https://api.github.com/repos/RZKCore/key-server/releases?per_page=20';
    private const CACHE_KEY = 'keyserver.github.latest_release';
    private const MAX_PACKAGE_BYTES = 100 * 1024 * 1024;

    /** @return array{tag: string, version: string, name: string, url: string, size: int, published_at: string, notes: string} */
    public function latest(bool $refresh = false): array
    {
        if (! $refresh) {
            try {
                $cached = cache()->get(self::CACHE_KEY);
            } catch (Throwable) {
                $cached = null;
            }
            if (is_array($cached) && isset($cached['tag'], $cached['version'], $cached['url'])) {
                return $cached;
            }
        }

        try {
            $response = service('curlrequest')->get(self::API_URL, [
                'headers' => [
                    'Accept' => 'application/vnd.github+json',
                    'User-Agent' => 'KeyServer-Updater',
                    'X-GitHub-Api-Version' => '2022-11-28',
                ],
                'connect_timeout' => 8,
                'timeout' => 15,
                'http_errors' => false,
            ]);
        } catch (Throwable $exception) {
            throw new RuntimeException('Não foi possível consultar o GitHub. Confira se a hospedagem permite conexões HTTPS de saída.', 0, $exception);
        }

        if ($response->getStatusCode() !== 200) {
            if ($response->getStatusCode() === 403 || $response->getStatusCode() === 429) {
                throw new RuntimeException('O GitHub limitou temporariamente as consultas. Tente novamente mais tarde ou use o envio manual do ZIP.');
            }
            throw new RuntimeException('O GitHub respondeu com HTTP ' . $response->getStatusCode() . '. Use o envio manual do ZIP se o problema continuar.');
        }

        $body = $response->getBody();
        if (strlen($body) > 2 * 1024 * 1024) {
            throw new RuntimeException('A resposta do GitHub excedeu o tamanho esperado.');
        }
        $releases = json_decode($body, true);
        if (! is_array($releases)) {
            throw new RuntimeException('O GitHub retornou uma resposta inválida.');
        }

        $candidates = [];
        foreach ($releases as $release) {
            if (! is_array($release) || ($release['draft'] ?? true) || ! is_string($release['tag_name'] ?? null)) {
                continue;
            }
            $tag = $release['tag_name'];
            if (! preg_match('/^v?\d+\.\d+\.\d+(?:-[A-Za-z0-9.-]+)?$/', $tag)) {
                continue;
            }
            $version = ltrim($tag, 'vV');
            $expectedAsset = 'key-server-v' . $version . '.zip';
            $asset = null;
            $assets = is_array($release['assets'] ?? null) ? $release['assets'] : [];
            foreach ($assets as $candidate) {
                if (is_array($candidate) && ($candidate['name'] ?? '') === $expectedAsset) {
                    $asset = $candidate;
                    break;
                }
            }
            if ($asset === null || ! is_string($asset['browser_download_url'] ?? null)) {
                continue;
            }
            $size = (int) ($asset['size'] ?? 0);
            if ($size < 1 || $size > self::MAX_PACKAGE_BYTES || ! $this->isOfficialAssetUrl($asset['browser_download_url'], $tag, $expectedAsset)) {
                continue;
            }

            $candidates[] = [
                'tag' => $tag,
                'version' => $version,
                'name' => is_string($release['name'] ?? null) ? $release['name'] : $tag,
                'url' => $asset['browser_download_url'],
                'size' => $size,
                'digest' => is_string($asset['digest'] ?? null) ? $asset['digest'] : '',
                'published_at' => is_string($release['published_at'] ?? null) ? $release['published_at'] : '',
                'notes' => is_string($release['body'] ?? null) ? mb_substr($release['body'], 0, 12000) : '',
            ];
        }

        if ($candidates === []) {
            throw new RuntimeException('Não encontrei uma Release publicada com o pacote oficial de instalação.');
        }

        usort($candidates, static fn (array $a, array $b): int => version_compare($b['version'], $a['version']));
        $latest = $candidates[0];
        try {
            cache()->save(self::CACHE_KEY, $latest, 900);
        } catch (Throwable) {
            // Update availability is still usable if the hosting cache is disabled.
        }

        return $latest;
    }

    public function download(array $release, string $tag): string
    {
        if (! isset($release['tag'], $release['version'], $release['url'], $release['size'], $release['digest']) || ! hash_equals((string) $release['tag'], $tag)) {
            throw new RuntimeException('A versão selecionada não corresponde à Release verificada. Atualize a página e tente novamente.');
        }

        if (! function_exists('curl_init')) {
            throw new RuntimeException('A extensão PHP cURL não está habilitada. Use o envio manual do ZIP ou peça à hospedagem para ativá-la.');
        }
        if (! $this->isOfficialAssetUrl($release['url'], $release['tag'], 'key-server-v' . $release['version'] . '.zip')) {
            throw new RuntimeException('O endereço do pacote não pertence à Release oficial.');
        }

        $directory = WRITEPATH . 'updates' . DIRECTORY_SEPARATOR . 'downloads';
        if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Não foi possível preparar a pasta temporária da atualização.');
        }
        $path = tempnam($directory, 'github-');
        if ($path === false) {
            throw new RuntimeException('Não foi possível criar um arquivo temporário para o pacote.');
        }
        @chmod($path, 0600);
        $file = @fopen($path, 'wb');
        if ($file === false) {
            @unlink($path);
            throw new RuntimeException('Não foi possível gravar o pacote temporário.');
        }

        $curl = curl_init($release['url']);
        if ($curl === false) {
            fclose($file);
            @unlink($path);
            throw new RuntimeException('Não foi possível iniciar a conexão segura com GitHub Releases.');
        }

        curl_setopt_array($curl, [
            CURLOPT_FILE => $file,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 4,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_USERAGENT => 'KeyServer-Updater',
            CURLOPT_HTTPHEADER => ['Accept: application/octet-stream'],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_NOPROGRESS => false,
            CURLOPT_PROGRESSFUNCTION => static function ($handle, float $downloadTotal, float $downloaded, float $uploadTotal, float $uploaded): int {
                return $downloadTotal > self::MAX_PACKAGE_BYTES || $downloaded > self::MAX_PACKAGE_BYTES ? 1 : 0;
            },
        ]);

        $success = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        fclose($file);

        $actualSize = is_file($path) ? (int) filesize($path) : 0;
        if ($success !== true || $status !== 200 || $actualSize < 1 || $actualSize > self::MAX_PACKAGE_BYTES || $actualSize !== $release['size']) {
            @unlink($path);
            if ($actualSize > self::MAX_PACKAGE_BYTES) {
                throw new RuntimeException('O pacote excede o limite de 100 MB.');
            }
            throw new RuntimeException('Não foi possível baixar o pacote oficial do GitHub' . ($error !== '' ? ': ' . $error : '.'));
        }

        if (preg_match('/^sha256:([a-f0-9]{64})$/i', $release['digest'], $match)) {
            $actualDigest = hash_file('sha256', $path);
            if (! is_string($actualDigest) || ! hash_equals(strtolower($match[1]), strtolower($actualDigest))) {
                @unlink($path);
                throw new RuntimeException('A verificação SHA-256 do pacote do GitHub falhou.');
            }
        }

        return $path;
    }

    private function isOfficialAssetUrl(string $url, string $tag, string $asset): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || strtolower((string) ($parts['host'] ?? '')) !== 'github.com') {
            return false;
        }

        $expectedPath = '/RZKCore/key-server/releases/download/' . rawurlencode($tag) . '/' . rawurlencode($asset);
        return ($parts['path'] ?? '') === $expectedPath
            && ! isset($parts['user'])
            && ! isset($parts['pass'])
            && ! isset($parts['query'])
            && ! isset($parts['fragment']);
    }
}

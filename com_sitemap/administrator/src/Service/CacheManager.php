<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Administrator\Service;

\defined('_JEXEC') or die;

/**
 * Cache em disco dos XML, um arquivo por fatia: {chave}.xml ou {chave}.xml.gz + {chave}.json (ETag e data).
 *
 * Chaves: "index-{idioma}" e "{fonte}-{página}-{idioma}" (idioma = "all" sem filtro de idioma).
 * O diretório é sempre o cache do SITE (JPATH_ROOT/cache), e não JPATH_CACHE: no admin JPATH_CACHE aponta
 * para administrator/cache e o warmup do painel gravaria onde o frontend nunca lê.
 */
final class CacheManager
{
    public function __construct(
        private readonly string $dir,
        private readonly bool $enabled,
        private readonly int $ttl,
        private readonly bool $gzip,
    ) {
    }

    public static function directory(): string
    {
        return JPATH_ROOT . '/cache/com_sitemap';
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function isGzip(): bool
    {
        return $this->gzip;
    }

    /**
     * Caminho de um arquivo válido para a chave/ETag; gera e grava se estiver ausente, vencido ou com ETag diferente.
     *
     * @param   \Closure(\XMLWriter): void  $write
     */
    public function fetch(string $key, string $etag, \Closure $write): string
    {
        if ($this->isFresh($key, $etag)) {
            return $this->path($key);
        }

        // Trava por chave: com o cache vencido, só uma requisição regenera; as demais esperam e reaproveitam.
        $this->ensureDirectory();
        $lock = fopen($this->dir . '/' . $key . '.lock', 'c');

        if ($lock === false || !flock($lock, LOCK_EX)) {
            throw new \RuntimeException('Não foi possível travar o cache do sitemap: ' . $key);
        }

        try {
            return $this->isFresh($key, $etag) ? $this->path($key) : $this->store($key, $etag, $write);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * Valor calculado guardado em JSON por $ttl segundos (usado para as fatias: evita a agregação no banco a cada hit).
     *
     * @param   \Closure(): array  $compute
     */
    public function remember(string $key, int $ttl, \Closure $compute): array
    {
        $file = $this->dir . '/' . $key . '.json';

        if (is_file($file) && (time() - (int) filemtime($file)) < $ttl) {
            $data = json_decode((string) file_get_contents($file), true);

            if (\is_array($data)) {
                return $data;
            }
        }

        $data = $compute();
        $this->ensureDirectory();
        file_put_contents($file, json_encode($data), LOCK_EX);

        return $data;
    }

    private function isFresh(string $key, string $etag): bool
    {
        $meta = $this->readMeta($key);

        return $meta !== null && is_file($this->path($key)) && $meta['etag'] === $etag && (time() - $meta['time']) < $this->ttl;
    }

    /**
     * Gera o XML em arquivo temporário e troca atomicamente (rename): leitores concorrentes nunca veem arquivo parcial.
     *
     * @param   \Closure(\XMLWriter): void  $write
     */
    public function store(string $key, string $etag, \Closure $write): string
    {
        $this->ensureDirectory();

        $path = $this->path($key);
        $tmp  = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';

        $writer = new \XMLWriter();

        if (!$writer->openUri(($this->gzip ? 'compress.zlib://' : '') . $tmp)) {
            throw new \RuntimeException('Não foi possível gravar o cache do sitemap em ' . $tmp);
        }

        try {
            $write($writer);
            $writer->flush();
            // Destruir o writer fecha o stream (e finaliza o gzip) antes do rename.
            $writer = null;
        } catch (\Throwable $e) {
            $writer = null;
            @unlink($tmp);

            throw $e;
        }

        if (!rename($tmp, $path)) {
            @unlink($tmp);

            throw new \RuntimeException('Não foi possível mover o cache do sitemap para ' . $path);
        }

        // Se a opção gzip foi alternada, remove a variante antiga da mesma chave.
        @unlink($this->dir . '/' . $key . ($this->gzip ? '.xml' : '.xml.gz'));

        file_put_contents($this->metaPath($key), json_encode(['etag' => $etag, 'time' => time()]), LOCK_EX);

        return $path;
    }

    /**
     * Invalida o índice e as páginas >= $fromPage de uma fonte, em todos os idiomas.
     *
     * Páginas posteriores também saem porque a entrada/saída de um item desloca os itens seguintes (offset).
     * Para o Googlebot isso não custa nada: o ETag vem dos dados, então uma página regenerada sem mudança real
     * continua respondendo 304.
     *
     * @return  int  Arquivos removidos.
     */
    public function invalidate(string $source, int $fromPage): int
    {
        $removed = 0;

        foreach ($this->files() as $file) {
            $name = basename($file);

            $isIndex = str_starts_with($name, 'index-') || str_starts_with($name, 'slices-' . $source . '-');
            $isPage  = preg_match('/^' . preg_quote($source, '/') . '-(\d+)-/', $name, $m) === 1 && (int) $m[1] >= $fromPage;

            if (($isIndex || $isPage) && @unlink($file)) {
                $removed++;
            }
        }

        return $removed;
    }

    /**
     * Apaga todo o cache e troca o "salt" do ETag, forçando o Googlebot a baixar tudo de novo (útil após mudar menus/SEF).
     */
    public function clear(): int
    {
        $removed = 0;

        foreach ($this->files() as $file) {
            if (@unlink($file)) {
                $removed++;
            }
        }

        $this->ensureDirectory();
        file_put_contents($this->dir . '/salt', bin2hex(random_bytes(8)), LOCK_EX);

        return $removed;
    }

    /**
     * Valor aleatório persistente que entra no ETag; muda só em clear().
     */
    public function salt(): string
    {
        $file = $this->dir . '/salt';

        if (!is_file($file)) {
            $this->ensureDirectory();
            file_put_contents($file, bin2hex(random_bytes(8)), LOCK_EX);
        }

        return trim((string) file_get_contents($file));
    }

    /**
     * @return  array{files: int, bytes: int, newest: ?int}
     */
    public function stats(): array
    {
        $files  = 0;
        $bytes  = 0;
        $newest = null;

        foreach ($this->files() as $file) {
            if (!preg_match('/\.xml(\.gz)?$/', $file)) {
                continue;
            }

            $files++;
            $bytes += (int) filesize($file);
            $newest = max($newest ?? 0, (int) filemtime($file));
        }

        return ['files' => $files, 'bytes' => $bytes, 'newest' => $newest];
    }

    private function path(string $key): string
    {
        return $this->dir . '/' . $key . ($this->gzip ? '.xml.gz' : '.xml');
    }

    private function metaPath(string $key): string
    {
        return $this->dir . '/' . $key . '.json';
    }

    /**
     * @return  array{etag: string, time: int}|null
     */
    private function readMeta(string $key): ?array
    {
        $file = $this->metaPath($key);

        if (!is_file($file)) {
            return null;
        }

        $meta = json_decode((string) file_get_contents($file), true);

        return \is_array($meta) && isset($meta['etag'], $meta['time'])
            ? ['etag' => (string) $meta['etag'], 'time' => (int) $meta['time']]
            : null;
    }

    /**
     * Arquivos de cache (xml, xml.gz, json), sem o salt nem o index.html de proteção.
     *
     * @return  string[]
     */
    private function files(): array
    {
        return glob($this->dir . '/*.{xml,gz,json}', GLOB_BRACE) ?: [];
    }

    private function ensureDirectory(): void
    {
        if (!is_dir($this->dir) && !mkdir($this->dir, 0755, true) && !is_dir($this->dir)) {
            throw new \RuntimeException('Não foi possível criar ' . $this->dir);
        }

        if (!is_file($this->dir . '/index.html')) {
            file_put_contents($this->dir . '/index.html', '<!DOCTYPE html><title></title>');
        }
    }
}

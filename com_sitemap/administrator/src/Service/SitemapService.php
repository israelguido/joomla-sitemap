<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Administrator\Service;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Exception\RouteNotFoundException;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use IsraelGuido\Component\Sitemap\Administrator\Source\CategorySource;
use IsraelGuido\Component\Sitemap\Administrator\Source\ContentSource;
use IsraelGuido\Component\Sitemap\Administrator\Source\Slice;
use IsraelGuido\Component\Sitemap\Administrator\Source\SourceInterface;
use IsraelGuido\Component\Sitemap\Administrator\Source\SourceRegistry;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\Event;

\defined('_JEXEC') or die;

/**
 * Núcleo do sitemap: fontes, fatias, ETags, geração XML (XMLWriter em streaming) e warmup.
 * Usado pelo site (XmlViews), pelo painel, pelo plugin de invalidação e pelo comando CLI.
 */
final class SitemapService
{
    public const DEFAULT_CHUNK = 10000;
    public const MAX_CHUNK     = 50000;
    public const XMLNS         = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    /** Flush do XMLWriter a cada N entradas: mantém a memória constante. */
    private const FLUSH_EVERY = 500;

    /** Validade (s) do resumo das fatias quando nenhuma invalidação ocorre (ex.: alteração direta no banco). */
    private const SLICES_TTL = 300;

    /** @var array<string, list<Slice>> */
    private array $slices = [];

    public function __construct(
        private readonly CacheManager $cache,
        private readonly SourceRegistry $registry,
        private readonly int $chunkSize,
        private readonly string $baseUrl,
        private readonly ?string $language,
    ) {
    }

    /**
     * Monta o serviço a partir das opções do componente e das fontes registradas por plugins.
     *
     * @param   string|null  $baseUrl  URL base do site (obrigatória no CLI quando não configurada).
     */
    public static function create(?string $baseUrl = null): self
    {
        $params   = ComponentHelper::getParams('com_sitemap');
        $db       = Factory::getContainer()->get(DatabaseInterface::class);
        $app      = Factory::getApplication();
        $excluded = array_values(array_filter(array_map('intval', (array) $params->get('exclude_categories', []))));

        // Validação na fronteira: o Google aceita no máximo 50.000 URLs por arquivo.
        $chunk = max(1, min(self::MAX_CHUNK, (int) $params->get('chunk_size', self::DEFAULT_CHUNK)));

        $registry = new SourceRegistry();

        if ($params->get('source_content', 1)) {
            $registry->register(new ContentSource($db, $excluded));
        }

        if ($params->get('source_categories', 1)) {
            $registry->register(new CategorySource($db, $excluded));
        }

        // Plugins (grupo "sitemap" ou "system") podem adicionar fontes.
        PluginHelper::importPlugin('sitemap', null, true, $app->getDispatcher());
        $app->getDispatcher()->dispatch(
            'onSitemapRegisterSources',
            new Event('onSitemapRegisterSources', ['registry' => $registry, 'params' => $params])
        );

        // shortcut: multi-idioma só é filtrado em requisições do site (a URL traz o idioma); warmup no admin/CLI
        // gera a versão "all". Adequado enquanto o filtro de idioma estiver desligado (caso do Feliz com Pouco).
        $language = $app->isClient('site') && Multilanguage::isEnabled() ? $app->getLanguage()->getTag() : null;

        $cache = new CacheManager(
            CacheManager::directory(),
            (bool) $params->get('cache_enabled', 1),
            max(60, (int) $params->get('cache_ttl', 86400)),
            (bool) $params->get('gzip', 0)
        );

        return new self($cache, $registry, $chunk, self::resolveBaseUrl($baseUrl ?? (string) $params->get('base_url', '')), $language);
    }

    /**
     * URL base com barra final. Ordem: valor informado > live_site > URL da requisição (indisponível no CLI).
     */
    private static function resolveBaseUrl(string $configured): string
    {
        $app = Factory::getApplication();
        $url = trim($configured) !== '' ? trim($configured) : trim((string) $app->get('live_site', ''));

        if ($url === '') {
            if ($app->isClient('cli')) {
                throw new \RuntimeException('Informe --base-url=https://www.seusite.com.br ou configure a URL base nas opções do Sitemap.');
            }

            $url = Uri::root();
        }

        if (!preg_match('#^https?://#i', $url)) {
            throw new \RuntimeException('URL base do sitemap inválida: ' . $url);
        }

        return rtrim($url, '/') . '/';
    }

    public function getCache(): CacheManager
    {
        return $this->cache;
    }

    public function getChunkSize(): int
    {
        return $this->chunkSize;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * @return  array<string, SourceInterface>
     */
    public function getSources(): array
    {
        return $this->registry->all();
    }

    public function indexUrl(): string
    {
        return $this->baseUrl . 'sitemap.xml';
    }

    public function urlsetUrl(string $source, int $page): string
    {
        return $this->baseUrl . 'sitemap-' . $source . '-' . $page . '.xml';
    }

    /**
     * Fatias de uma fonte (memoizadas na requisição).
     *
     * @return  list<Slice>
     */
    public function getSlices(SourceInterface $source): array
    {
        $name = $source->getName();

        // Toda requisição (inclusive 304 e 404) precisa das fatias. Guardá-las por SLICES_TTL impede que hits anônimos
        // repetidos rodem a agregação sobre a tabela inteira. O plugin apaga este arquivo quando o conteúdo muda.
        return $this->slices[$name] ??= array_map(
            static fn (array $s) => new Slice($s['page'], $s['count'], $s['firstId'], $s['lastId'], $s['lastmod']),
            $this->cache->remember(
                'slices-' . $name . '-' . $this->chunkSize . '-' . $this->languageKey(),
                self::SLICES_TTL,
                fn () => array_map(static fn (Slice $s) => (array) $s, $source->getSlices($this->chunkSize, $this->language))
            )
        );
    }

    /**
     * Documento do índice (<sitemapindex>).
     */
    public function indexDocument(): SitemapDocument
    {
        $parts = [];

        foreach ($this->registry->all() as $name => $source) {
            $parts[$name] = [$source->getStamp(), array_map(static fn (Slice $s) => $s->fingerprint(), $this->getSlices($source))];
        }

        return new SitemapDocument(
            'index-' . $this->languageKey(),
            $this->etag(['index', $parts]),
            fn (\XMLWriter $w) => $this->writeIndex($w)
        );
    }

    /**
     * Documento de uma página (<urlset>).
     *
     * @throws  RouteNotFoundException  Fonte inexistente/desativada ou página fora de 1..total.
     */
    public function urlsetDocument(string $sourceName, int $page): SitemapDocument
    {
        $source = $this->registry->get($sourceName);
        $slices = $source ? $this->getSlices($source) : [];

        if ($source === null || $page < 1 || $page > \count($slices)) {
            throw new RouteNotFoundException('Sitemap não encontrado.', 404);
        }

        $slice = $slices[$page - 1];

        return new SitemapDocument(
            $sourceName . '-' . $page . '-' . $this->languageKey(),
            $this->etag(['urlset', $sourceName, $source->getStamp(), $slice->fingerprint()]),
            fn (\XMLWriter $w) => $this->writeUrlset($w, $source, $page)
        );
    }

    /**
     * Gera índice e todas as páginas no cache em disco.
     *
     * @param   (callable(string $key, float $seconds): void)|null  $progress
     *
     * @return  int  Arquivos gerados.
     */
    public function warmup(?callable $progress = null): int
    {
        $documents = [$this->indexDocument()];

        foreach ($this->registry->all() as $name => $source) {
            foreach ($this->getSlices($source) as $slice) {
                $documents[] = $this->urlsetDocument($name, $slice->page);
            }
        }

        foreach ($documents as $doc) {
            $start = microtime(true);
            $this->cache->fetch($doc->key, $doc->etag, $doc->write);

            if ($progress !== null) {
                $progress($doc->key, microtime(true) - $start);
            }
        }

        return \count($documents);
    }

    /**
     * Invalida o cache afetado por uma alteração de conteúdo (chamado pelo plugin).
     *
     * @param   int[]  $ids
     *
     * @return  int  Arquivos removidos.
     */
    public function invalidate(string $context, array $ids): int
    {
        $removed = 0;

        foreach ($this->registry->all() as $name => $source) {
            $page = $source->getFirstAffectedPage($context, $ids, $this->chunkSize, $this->language);

            if ($page !== null) {
                $removed += $this->cache->invalidate($name, max(1, $page));
            }
        }

        return $removed;
    }

    private function writeIndex(\XMLWriter $w): void
    {
        $w->startDocument('1.0', 'UTF-8');
        $w->startElement('sitemapindex');
        $w->writeAttribute('xmlns', self::XMLNS);

        foreach ($this->registry->all() as $name => $source) {
            foreach ($this->getSlices($source) as $slice) {
                $w->startElement('sitemap');
                $w->writeElement('loc', $this->urlsetUrl($name, $slice->page));
                $this->writeLastmod($w, $slice->lastmod);
                $w->endElement();
            }
        }

        $w->endElement();
        $w->endDocument();
        $w->flush();
    }

    private function writeUrlset(\XMLWriter $w, SourceInterface $source, int $page): void
    {
        $w->startDocument('1.0', 'UTF-8');
        $w->startElement('urlset');
        $w->writeAttribute('xmlns', self::XMLNS);

        $i = 0;

        // Só <loc> e <lastmod>: o Google ignora <changefreq> e <priority>.
        foreach ($source->getEntries($page, $this->chunkSize, $this->language) as $entry) {
            $w->startElement('url');
            $w->writeElement('loc', $entry['loc'] ?? $this->absoluteUrl($entry['route']));
            $this->writeLastmod($w, $entry['lastmod'] ?? null);
            $w->endElement();

            if (++$i % self::FLUSH_EVERY === 0) {
                $w->flush();
            }
        }

        $w->endElement();
        $w->endDocument();
        $w->flush();
    }

    /**
     * Rota interna -> URL SEF absoluta, igual em site, admin e CLI.
     *
     * Route::link(..., $xhtml = false): com true o "&" sairia como "&amp;" e o XMLWriter escaparia de novo.
     * O caminho relativo vem com Uri::root(true) na frente; trocamos esse prefixo pela URL base configurada,
     * porque no CLI não existe host de requisição.
     */
    private function absoluteUrl(string $route): string
    {
        $path = (string) Route::link('site', $route, false, Route::TLS_IGNORE, false);

        try {
            $rootPath = Uri::root(true);
        } catch (\RuntimeException) {
            $rootPath = '';
        }

        if ($rootPath !== '' && str_starts_with($path, $rootPath . '/')) {
            $path = substr($path, \strlen($rootPath));
        }

        return $this->baseUrl . ltrim($path, '/');
    }

    private function writeLastmod(\XMLWriter $w, ?string $sqlDate): void
    {
        if ($sqlDate === null || $sqlDate === '' || str_starts_with($sqlDate, '0000')) {
            return;
        }

        // Datas do Joomla ficam em UTC no banco; ATOM = ISO 8601 com timezone (W3C Datetime).
        $date = new \DateTimeImmutable($sqlDate, new \DateTimeZone('UTC'));
        $w->writeElement('lastmod', $date->format(\DateTimeInterface::ATOM));
    }

    private function etag(array $parts): string
    {
        return sha1(json_encode([$this->cache->salt(), $this->chunkSize, $this->baseUrl, $this->language, $parts]));
    }

    private function languageKey(): string
    {
        return $this->language ?? 'all';
    }
}

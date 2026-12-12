<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Site\View;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Factory;
use IsraelGuido\Component\Sitemap\Administrator\Service\CacheManager;
use IsraelGuido\Component\Sitemap\Administrator\Service\SitemapDocument;

\defined('_JEXEC') or die;

/**
 * Resposta HTTP comum às XmlViews: ETag/304, cabeçalhos, cache em disco (opcionalmente gzip) ou streaming direto.
 *
 * A resposta é enviada aqui e a aplicação é encerrada: o documento/template do Joomla não entra no fluxo,
 * e os buffers de saída do Joomla são descartados para o XML ir direto ao cliente com memória constante.
 */
trait XmlResponseTrait
{
    protected function respond(SitemapDocument $doc, CacheManager $cache): never
    {
        /** @var CMSApplicationInterface $app */
        $app   = Factory::getApplication();
        $input = $app->getInput();
        $etag  = '"' . $doc->etag . '"';

        $app->setHeader('Content-Type', 'application/xml; charset=utf-8', true);
        $app->setHeader('X-Robots-Tag', 'noindex, follow', true);
        $app->setHeader('Cache-Control', 'public, max-age=3600', true);
        $app->setHeader('ETag', $etag, true);

        if ($cache->isEnabled() && $cache->isGzip()) {
            $app->setHeader('Vary', 'Accept-Encoding', true);
        }

        if (self::etagMatches($input->server->getString('HTTP_IF_NONE_MATCH', ''), $doc->etag)) {
            $app->setHeader('Status', '304', true);
            $this->finish($app);
        }

        $isHead = strtoupper($input->server->getString('REQUEST_METHOD', 'GET')) === 'HEAD';

        if (!$cache->isEnabled()) {
            $this->sendHeaders($app);

            if (!$isHead) {
                $writer = new \XMLWriter();
                $writer->openUri('php://output');
                ($doc->write)($writer);
            }

            $this->finish($app, false);
        }

        $path   = $cache->fetch($doc->key, $doc->etag, $doc->write);
        $isGzip = str_ends_with($path, '.gz');

        if ($isGzip && self::acceptsGzip($input->server->getString('HTTP_ACCEPT_ENCODING', ''))) {
            $app->setHeader('Content-Encoding', 'gzip', true);
            $app->setHeader('Content-Length', (string) filesize($path), true);
            $this->sendHeaders($app);
            $isHead || readfile($path);
        } elseif ($isGzip) {
            // Cliente sem gzip: descompacta em streaming.
            $this->sendHeaders($app);
            $isHead || readgzfile($path);
        } else {
            $app->setHeader('Content-Length', (string) filesize($path), true);
            $this->sendHeaders($app);
            $isHead || readfile($path);
        }

        $this->finish($app, false);
    }

    /**
     * Compara If-None-Match (lista, aspas, prefixo W/ e "*") com o ETag atual.
     */
    private static function etagMatches(string $header, string $etag): bool
    {
        foreach (explode(',', $header) as $candidate) {
            $candidate = trim($candidate);

            if ($candidate === '*' || trim(preg_replace('#^W/#', '', $candidate), '"') === $etag) {
                return true;
            }
        }

        return false;
    }

    private static function acceptsGzip(string $header): bool
    {
        foreach (explode(',', strtolower($header)) as $part) {
            [$coding, $params] = array_pad(explode(';', $part, 2), 2, '');

            // "gzip;q=0" significa recusa explícita.
            if (\in_array(trim($coding), ['gzip', '*'], true) && !preg_match('/q\s*=\s*0(\.0*)?\s*$/', $params)) {
                return true;
            }
        }

        return false;
    }

    private function sendHeaders(CMSApplicationInterface $app): void
    {
        // Descarta buffers abertos pelo Joomla (renderComponent etc.) para não acumular o XML em memória.
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $app->sendHeaders();
    }

    private function finish(CMSApplicationInterface $app, bool $sendHeaders = true): never
    {
        if ($sendHeaders) {
            $this->sendHeaders($app);
        }

        $app->close();
    }
}

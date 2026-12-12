<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Administrator\Model;

use Joomla\CMS\MVC\Model\BaseModel;
use IsraelGuido\Component\Sitemap\Administrator\Service\SitemapService;
use IsraelGuido\Component\Sitemap\Administrator\Source\Slice;

\defined('_JEXEC') or die;

/**
 * Dados do painel: URL do índice, URLs elegíveis e páginas por fonte, estado do cache.
 */
final class DashboardModel extends BaseModel
{
    /**
     * @return  array{
     *     indexUrl: string,
     *     chunkSize: int,
     *     sources: list<array{name: string, label: string, urls: int, pages: int, firstUrl: ?string}>,
     *     cache: array{enabled: bool, gzip: bool, files: int, bytes: int, newest: ?int}
     * }
     */
    public function getStatus(): array
    {
        $service = SitemapService::create();
        $sources = [];

        foreach ($service->getSources() as $name => $source) {
            $slices = $service->getSlices($source);

            $sources[] = [
                'name'     => $name,
                'label'    => $source->getLabel(),
                'urls'     => array_sum(array_map(static fn (Slice $s) => $s->count, $slices)),
                'pages'    => \count($slices),
                'firstUrl' => $slices ? $service->urlsetUrl($name, 1) : null,
            ];
        }

        $cache = $service->getCache();

        return [
            'indexUrl'  => $service->indexUrl(),
            'chunkSize' => $service->getChunkSize(),
            'sources'   => $sources,
            'cache'     => ['enabled' => $cache->isEnabled(), 'gzip' => $cache->isGzip()] + $cache->stats(),
        ];
    }
}

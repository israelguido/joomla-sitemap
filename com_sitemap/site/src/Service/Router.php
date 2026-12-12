<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Site\Service;

use Joomla\CMS\Component\Router\RouterInterface;

\defined('_JEXEC') or die;

/**
 * Router do componente: converte view=index / view=urlset&source=X&page=N em "sitemap.xml" / "sitemap-X-N.xml".
 *
 * Importante: o SiteRouter do Joomla só delega ao router do componente quando há item de menu ou prefixo
 * /component/sitemap/. As URLs na RAIZ (/sitemap.xml) são reconhecidas por SitemapRoute::parse(), anexada ao
 * SiteRouter pelo plg_system_sitemap. Ambos usam o mesmo padrão (SitemapRoute::match).
 */
final class Router implements RouterInterface
{
    /**
     * Assinatura compatível com Joomla\CMS\Component\Router\RouterFactory (app, menu, categoryFactory, db);
     * nenhum desses serviços é necessário aqui.
     */
    public function __construct(mixed ...$unused)
    {
    }

    public function preprocess($query)
    {
        return $query;
    }

    public function build(&$query)
    {
        $view = $query['view'] ?? 'index';

        if ($view === 'urlset' && isset($query['source'], $query['page'])) {
            $segment = 'sitemap-' . $query['source'] . '-' . (int) $query['page'] . '.xml';
        } else {
            $segment = 'sitemap.xml';
        }

        unset($query['view'], $query['source'], $query['page'], $query['format']);

        return [$segment];
    }

    public function parse(&$segments)
    {
        $vars = SitemapRoute::match(implode('/', $segments));
        $segments = [];

        return $vars ?? [];
    }
}

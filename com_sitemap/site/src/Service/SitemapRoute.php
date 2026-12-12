<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Site\Service;

use Joomla\CMS\Router\SiteRouter;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/**
 * Reconhecimento das URLs públicas /sitemap.xml e /sitemap-{fonte}-{página}.xml.
 */
final class SitemapRoute
{
    /**
     * Variáveis de requisição para um caminho, ou null se não for URL de sitemap.
     *
     * @return  array{option: string, view: string, format: string, source?: string, page?: int}|null
     */
    public static function match(string $path): ?array
    {
        if (!preg_match('#^sitemap(?:-([a-z0-9_]+)-([0-9]{1,6}))?\.xml$#', $path, $m)) {
            return null;
        }

        $vars = ['option' => 'com_sitemap', 'view' => 'index', 'format' => 'xml'];

        if (!empty($m[1])) {
            $vars['view']   = 'urlset';
            $vars['source'] = $m[1];
            $vars['page']   = (int) $m[2];
        }

        return $vars;
    }

    /**
     * Regra de parse (SiteRouter::PROCESS_BEFORE) anexada pelo plg_system_sitemap.
     * Roda depois de parseInit (caminho já sem base/index.php) e, com "Sufixo de URL" ligado, depois de parseFormat
     * (que tira ".xml" do caminho e põe format=xml); por isso a extensão é recomposta antes do match.
     */
    public static function parse(SiteRouter $router, Uri $uri): void
    {
        $path = $uri->getPath();

        if ($uri->getVar('format') === 'xml' && !str_ends_with($path, '.xml')) {
            $path .= '.xml';
        }

        $vars = self::match($path);

        if ($vars === null) {
            return;
        }

        foreach ($vars as $name => $value) {
            $uri->setVar($name, $value);
        }

        // Caminho vazio: o parseSefRoute do core não tenta casar "sitemap.xml" com itens de menu.
        $uri->setPath('');
    }
}

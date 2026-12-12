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
 * Um XML a servir: chave de cache, ETag (calculado sem gerar o XML) e o gerador.
 */
final readonly class SitemapDocument
{
    /**
     * @param   \Closure(\XMLWriter): void  $write
     */
    public function __construct(
        public string $key,
        public string $etag,
        public \Closure $write,
    ) {
    }
}

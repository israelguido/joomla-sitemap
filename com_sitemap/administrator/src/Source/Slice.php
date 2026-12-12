<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Administrator\Source;

\defined('_JEXEC') or die;

/**
 * Resumo de uma página (fatia) de uma fonte. É a base do <lastmod> do índice e do ETag.
 */
final readonly class Slice
{
    public function __construct(
        public int $page,
        public int $count,
        public int $firstId,
        public int $lastId,
        /** Maior GREATEST(modified, created) da fatia, em SQL UTC, ou null. */
        public ?string $lastmod,
    ) {
    }

    /**
     * Impressão digital usada no ETag: muda quando qualquer item da fatia entra, sai ou é modificado.
     */
    public function fingerprint(): string
    {
        return $this->page . ':' . $this->count . ':' . $this->firstId . ':' . $this->lastId . ':' . $this->lastmod;
    }
}

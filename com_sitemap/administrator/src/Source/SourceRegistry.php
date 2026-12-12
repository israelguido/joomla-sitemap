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
 * Coleção de fontes ativas. Passada aos plugins no evento `onSitemapRegisterSources` (argumento `registry`).
 */
final class SourceRegistry
{
    /** @var array<string, SourceInterface> */
    private array $sources = [];

    /**
     * Registra (ou substitui) uma fonte pelo nome.
     *
     * @throws  \InvalidArgumentException  Nome fora de [a-z0-9_], o que quebraria o padrão /sitemap-{name}-{page}.xml.
     */
    public function register(SourceInterface $source): void
    {
        $name = $source->getName();

        if (!preg_match('/^[a-z0-9_]+$/', $name)) {
            throw new \InvalidArgumentException('Nome de fonte de sitemap inválido: ' . $name);
        }

        $this->sources[$name] = $source;
    }

    public function get(string $name): ?SourceInterface
    {
        return $this->sources[$name] ?? null;
    }

    /**
     * @return  array<string, SourceInterface>
     */
    public function all(): array
    {
        return $this->sources;
    }
}

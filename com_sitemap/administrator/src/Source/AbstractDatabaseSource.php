<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Administrator\Source;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/**
 * Base para fontes que vêm de uma tabela com coluna `id`.
 *
 * A subclasse só descreve o filtro de elegibilidade (baseQuery), a expressão de lastmod,
 * as colunas extras de cada entrada e como transformar a linha em rota.
 * Os valores entram na SQL via quote()/cast (int), porque baseQuery() é usada como subconsulta
 * em string e bind() se perderia nessa conversão.
 */
abstract class AbstractDatabaseSource implements SourceInterface
{
    /** Trecho de JSON gravado pelo Joomla quando o campo Robots é "noindex, ...". */
    protected const NOINDEX_LIKE = '%"robots":"noindex%';

    /**
     * @param   int[]  $excludedCategories  Categorias (e subcategorias) excluídas do sitemap.
     */
    public function __construct(
        protected DatabaseInterface $db,
        protected array $excludedCategories = [],
    ) {
    }

    /**
     * Consulta com FROM/JOIN/WHERE de elegibilidade. A tabela principal deve ter alias `a`.
     */
    abstract protected function baseQuery(?string $language): QueryInterface;

    /**
     * Expressão SQL da data de modificação de uma linha (ex.: GREATEST(a.modified, a.created)).
     */
    abstract protected function lastmodExpression(): string;

    /**
     * Colunas extras necessárias para montar a rota de cada entrada.
     *
     * @return  string[]
     */
    abstract protected function entryColumns(): array;

    /**
     * Rota interna não-SEF de uma linha.
     */
    abstract protected function routeFor(object $row): string;

    /**
     * @inheritDoc
     */
    public function getSlices(int $chunkSize, ?string $language): array
    {
        $inner = $this->baseQuery($language)
            ->select('a.id, ' . $this->lastmodExpression() . ' AS lm, ROW_NUMBER() OVER (ORDER BY a.id) AS rn');

        // Uma única consulta agrega todas as fatias (window function: MySQL 8 / MariaDB 10.2+).
        $bucket = 'FLOOR((t.rn - 1) / ' . $chunkSize . ')';
        $sql    = 'SELECT ' . $bucket . ' + 1 AS page, COUNT(*) AS cnt, MIN(t.id) AS first_id,'
            . ' MAX(t.id) AS last_id, MAX(t.lm) AS lastmod'
            . ' FROM (' . $inner . ') AS t GROUP BY ' . $bucket . ' ORDER BY page';

        $slices = [];

        foreach ($this->db->setQuery($sql)->loadObjectList() as $row) {
            $slices[] = new Slice(
                (int) $row->page,
                (int) $row->cnt,
                (int) $row->first_id,
                (int) $row->last_id,
                $row->lastmod !== null ? (string) $row->lastmod : null
            );
        }

        return $slices;
    }

    /**
     * @inheritDoc
     */
    public function getEntries(int $page, int $chunkSize, ?string $language): iterable
    {
        $query = $this->baseQuery($language)
            ->select('a.id, ' . $this->lastmodExpression() . ' AS lm')
            ->select($this->entryColumns())
            ->order('a.id ASC')
            ->setLimit($chunkSize, ($page - 1) * $chunkSize);

        // getIterator() percorre o resultado linha a linha, sem montar um array com a página inteira.
        foreach ($this->db->setQuery($query)->getIterator() as $row) {
            yield ['route' => $this->routeFor($row), 'lastmod' => $row->lm !== null ? (string) $row->lm : null];
        }
    }

    /**
     * Página em que um id elegível cairia: (quantidade de ids elegíveis menores) / chunk + 1.
     */
    protected function pageOfId(int $id, int $chunkSize, ?string $language): int
    {
        $query = $this->baseQuery($language)
            ->select('COUNT(*)')
            ->where('a.id < ' . $id);

        return intdiv((int) $this->db->setQuery($query)->loadResult(), $chunkSize) + 1;
    }

    /**
     * Página da menor id afetada; páginas seguintes também mudam se o item entrou/saiu da lista.
     *
     * @param   int[]  $ids
     */
    protected function firstPageOfIds(array $ids, int $chunkSize, ?string $language): int
    {
        $ids = array_filter(array_map('intval', $ids));

        return $ids ? $this->pageOfId(min($ids), $chunkSize, $language) : 1;
    }

    /**
     * Subconsulta que encontra um ancestral (ou a própria categoria `$alias`) que tira a categoria do sitemap:
     * despublicado, não público ou excluído nas opções do componente.
     */
    protected function blockedCategorySubquery(string $alias): string
    {
        $db    = $this->db;
        $block = ['p.published <> 1', 'p.access <> 1'];

        if ($this->excludedCategories) {
            $block[] = 'p.id IN (' . implode(',', array_map('intval', $this->excludedCategories)) . ')';
        }

        return 'SELECT 1 FROM ' . $db->quoteName('#__categories', 'p')
            . ' WHERE p.lft <= ' . $alias . '.lft AND p.rgt >= ' . $alias . '.rgt'
            . ' AND p.extension = ' . $db->quote('com_content')
            . ' AND (' . implode(' OR ', $block) . ')';
    }

    /**
     * Filtro de idioma (só quando o filtro de idioma do site está ativo).
     */
    protected function applyLanguage(QueryInterface $query, ?string $language): void
    {
        if ($language !== null) {
            $query->where('a.language IN (' . $this->db->quote($language) . ', ' . $this->db->quote('*') . ')');
        }
    }
}

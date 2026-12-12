<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Administrator\Source;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/**
 * Artigos (#__content) visíveis para visitantes e indexáveis.
 */
final class ContentSource extends AbstractDatabaseSource
{
    public function getName(): string
    {
        return 'content';
    }

    public function getLabel(): string
    {
        return Text::_('COM_SITEMAP_SOURCE_CONTENT');
    }

    protected function baseQuery(?string $language): QueryInterface
    {
        $db  = $this->db;
        $now = $db->quote(Factory::getDate()->toSql());

        $query = $db->getQuery(true)
            ->from($db->quoteName('#__content', 'a'))
            ->join('INNER', $db->quoteName('#__categories', 'c'), 'c.id = a.catid')
            ->where('a.state = 1')
            ->where('a.access = 1')
            ->where('(a.publish_up IS NULL OR a.publish_up <= ' . $now . ')')
            ->where('(a.publish_down IS NULL OR a.publish_down > ' . $now . ')')
            ->where('a.metadata NOT LIKE ' . $db->quote(self::NOINDEX_LIKE))
            ->where('c.extension = ' . $db->quote('com_content'))
            // Categoria do artigo e todos os ancestrais publicados, públicos e não excluídos.
            ->where('NOT EXISTS (' . $this->blockedCategorySubquery('c') . ')');

        $this->applyLanguage($query, $language);

        return $query;
    }

    protected function lastmodExpression(): string
    {
        return 'GREATEST(a.modified, a.created)';
    }

    protected function entryColumns(): array
    {
        return ['a.alias', 'a.catid', 'a.language'];
    }

    protected function routeFor(object $row): string
    {
        return RouteHelper::getArticleRoute($row->id . ':' . $row->alias, (int) $row->catid, (string) $row->language);
    }

    public function getFirstAffectedPage(string $context, array $ids, int $chunkSize, ?string $language): ?int
    {
        return match ($context) {
            'com_content.article', 'com_content.form' => $this->firstPageOfIds($ids, $chunkSize, $language),
            // Alias/estado de categoria muda a URL ou a visibilidade de todos os artigos dela.
            'com_categories.category'                => 1,
            default                                   => null,
        };
    }

    /**
     * A URL do artigo inclui o caminho da categoria: alteração em categoria precisa mudar o ETag.
     */
    public function getStamp(): string
    {
        $db    = $this->db;
        $query = $db->getQuery(true)
            ->select('MAX(GREATEST(modified_time, created_time))')
            ->from($db->quoteName('#__categories'))
            ->where('extension = ' . $db->quote('com_content'));

        return (string) $db->setQuery($query)->loadResult();
    }
}

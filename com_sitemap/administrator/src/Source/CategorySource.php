<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

namespace IsraelGuido\Component\Sitemap\Administrator\Source;

use Joomla\CMS\Language\Text;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/**
 * Categorias de artigos (#__categories, extension = com_content) públicas e indexáveis.
 */
final class CategorySource extends AbstractDatabaseSource
{
    public function getName(): string
    {
        return 'categories';
    }

    public function getLabel(): string
    {
        return Text::_('COM_SITEMAP_SOURCE_CATEGORIES');
    }

    protected function baseQuery(?string $language): QueryInterface
    {
        $db = $this->db;

        $query = $db->getQuery(true)
            ->from($db->quoteName('#__categories', 'a'))
            ->where('a.extension = ' . $db->quote('com_content'))
            ->where('a.level > 0')
            ->where('a.metadata NOT LIKE ' . $db->quote(self::NOINDEX_LIKE))
            // A própria categoria e os ancestrais: publicados (published = 1), públicos (access = 1) e não excluídos.
            ->where('NOT EXISTS (' . $this->blockedCategorySubquery('a') . ')');

        $this->applyLanguage($query, $language);

        return $query;
    }

    protected function lastmodExpression(): string
    {
        return 'GREATEST(a.modified_time, a.created_time)';
    }

    protected function entryColumns(): array
    {
        return ['a.language'];
    }

    protected function routeFor(object $row): string
    {
        return RouteHelper::getCategoryRoute((int) $row->id, (string) $row->language);
    }

    public function getFirstAffectedPage(string $context, array $ids, int $chunkSize, ?string $language): ?int
    {
        return $context === 'com_categories.category' ? $this->firstPageOfIds($ids, $chunkSize, $language) : null;
    }

    public function getStamp(): string
    {
        return '';
    }
}

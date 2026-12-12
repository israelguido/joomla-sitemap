<?php

/**
 * @package     com_sitemap
 * @copyright   (C) 2026 Feliz com Pouco
 * @license     GNU General Public License version 2 or later
 */

declare(strict_types=1);

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \IsraelGuido\Component\Sitemap\Administrator\View\Dashboard\HtmlView $this */

$status = $this->status;
$esc    = fn ($value): string => $this->escape((string) $value);
$num    = static fn (int $value): string => number_format($value, 0, ',', '.');

$this->getDocument()->getWebAssetManager()->addInlineScript(
    "document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-sitemap-copy]');
        if (!btn) { return; }
        var input = document.getElementById(btn.getAttribute('data-sitemap-copy'));
        navigator.clipboard.writeText(input.value).then(function () {
            btn.textContent = " . json_encode(Text::_('COM_SITEMAP_COPIED')) . ";
        });
    });"
);
?>
<form action="<?php echo Route::_('index.php?option=com_sitemap&view=dashboard'); ?>" method="post" name="adminForm" id="adminForm">
    <?php if ($this->error !== null) : ?>
        <div class="alert alert-danger"><?php echo $esc(Text::sprintf('COM_SITEMAP_STATUS_ERROR', $this->error)); ?></div>
    <?php else : ?>
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="card-title h4"><?php echo Text::_('COM_SITEMAP_INDEX_URL'); ?></h2>
                <div class="input-group">
                    <input type="text" class="form-control" id="sitemap-index-url" readonly
                           value="<?php echo $esc($status['indexUrl']); ?>"
                           aria-label="<?php echo Text::_('COM_SITEMAP_INDEX_URL'); ?>">
                    <button type="button" class="btn btn-primary" data-sitemap-copy="sitemap-index-url">
                        <?php echo Text::_('COM_SITEMAP_COPY'); ?>
                    </button>
                    <a class="btn btn-secondary" href="<?php echo $esc($status['indexUrl']); ?>" target="_blank" rel="noopener">
                        <?php echo Text::_('COM_SITEMAP_OPEN'); ?>
                    </a>
                </div>
                <p class="form-text mb-0"><?php echo Text::sprintf('COM_SITEMAP_CHUNK_INFO', $num($status['chunkSize'])); ?></p>
            </div>
        </div>

        <table class="table table-striped" id="sitemapSources">
            <caption class="visually-hidden"><?php echo Text::_('COM_SITEMAP_SOURCES'); ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?php echo Text::_('COM_SITEMAP_SOURCE'); ?></th>
                    <th scope="col" class="text-end"><?php echo Text::_('COM_SITEMAP_URLS'); ?></th>
                    <th scope="col" class="text-end"><?php echo Text::_('COM_SITEMAP_PAGES'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_SITEMAP_FIRST_PAGE'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$status['sources']) : ?>
                    <tr><td colspan="4"><?php echo Text::_('COM_SITEMAP_NO_SOURCES'); ?></td></tr>
                <?php endif; ?>
                <?php foreach ($status['sources'] as $source) : ?>
                    <tr>
                        <th scope="row"><?php echo $esc($source['label']); ?> <code><?php echo $esc($source['name']); ?></code></th>
                        <td class="text-end"><?php echo $num($source['urls']); ?></td>
                        <td class="text-end"><?php echo $num($source['pages']); ?></td>
                        <td>
                            <?php if ($source['firstUrl']) : ?>
                                <a href="<?php echo $esc($source['firstUrl']); ?>" target="_blank" rel="noopener"><?php echo $esc($source['firstUrl']); ?></a>
                            <?php else : ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="card">
            <div class="card-body">
                <h2 class="card-title h4"><?php echo Text::_('COM_SITEMAP_CACHE'); ?></h2>
                <?php if (!$status['cache']['enabled']) : ?>
                    <p class="mb-0"><span class="badge bg-warning text-dark"><?php echo Text::_('COM_SITEMAP_CACHE_OFF'); ?></span></p>
                <?php else : ?>
                    <ul class="list-unstyled mb-0">
                        <li><span class="badge bg-success"><?php echo Text::_('COM_SITEMAP_CACHE_ON'); ?></span>
                            <?php echo $status['cache']['gzip'] ? '<span class="badge bg-info">gzip</span>' : ''; ?></li>
                        <li><?php echo Text::sprintf('COM_SITEMAP_CACHE_FILES', $num($status['cache']['files'])); ?></li>
                        <li><?php echo Text::sprintf('COM_SITEMAP_CACHE_SIZE', HTMLHelper::_('number.bytes', $status['cache']['bytes'])); ?></li>
                        <li><?php echo Text::sprintf(
                            'COM_SITEMAP_CACHE_NEWEST',
                            $status['cache']['newest'] ? HTMLHelper::_('date', '@' . $status['cache']['newest'], 'd/m/Y H:i:s') : '—'
                        ); ?></li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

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
 * Contrato de uma fonte de URLs do sitemap.
 *
 * Fontes externas são registradas por plugins no evento `onSitemapRegisterSources`:
 *
 *     public function onSitemapRegisterSources(\Joomla\Event\Event $event): void
 *     {
 *         $event->getArgument('registry')->register(new MinhaSource($this->getDatabase()));
 *     }
 *
 * Regras que toda fonte deve seguir para o particionamento ficar estável:
 * - as fatias são sempre calculadas em `id ASC` (editar item antigo não move itens entre páginas);
 * - getSlices() e getEntries() usam exatamente o mesmo filtro de elegibilidade.
 */
interface SourceInterface
{
    /**
     * Nome curto usado na URL: /sitemap-{name}-{page}.xml. Somente [a-z0-9_].
     */
    public function getName(): string;

    /**
     * Rótulo exibido no painel administrativo.
     */
    public function getLabel(): string;

    /**
     * Fatias (páginas) existentes, em ordem de página, com contagem, faixa de ids e maior data de modificação.
     *
     * @return  list<Slice>
     */
    public function getSlices(int $chunkSize, ?string $language): array;

    /**
     * Entradas de uma página. Cada item é um array com:
     * - `route`   (string) rota interna não-SEF (ex.: index.php?option=com_content&view=article&id=1), OU
     * - `loc`     (string) URL absoluta já pronta;
     * - `lastmod` (?string) data SQL em UTC (Y-m-d H:i:s) ou null.
     *
     * @return  iterable<array{route?: string, loc?: string, lastmod: ?string}>
     */
    public function getEntries(int $page, int $chunkSize, ?string $language): iterable;

    /**
     * Página a partir da qual o cache desta fonte deve ser invalidado após uma alteração no CMS.
     *
     * @param   string  $context  Contexto do evento (ex.: com_content.article).
     * @param   int[]   $ids      Ids afetados.
     *
     * @return  int|null  null = alteração não afeta esta fonte; 1 = invalidar tudo.
     */
    public function getFirstAffectedPage(string $context, array $ids, int $chunkSize, ?string $language): ?int;

    /**
     * Marca de versão de dados externos às linhas da fonte que mudam as URLs geradas
     * (ex.: alias de categoria muda a URL do artigo sem alterar `modified` do artigo). Entra no ETag.
     */
    public function getStamp(): string;
}

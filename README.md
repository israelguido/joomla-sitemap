# pkg_sitemap — Sitemap XML para Joomla 6

Pacote com `com_sitemap` + `plg_system_sitemap`, que gera sitemaps XML para o Googlebot em sites grandes:

- `/sitemap.xml`: índice (`<sitemapindex>`) com uma entrada por página de cada fonte;
- `/sitemap-{fonte}-{página}.xml`: páginas (`<urlset>`) com até `chunk_size` URLs (padrão 10.000, máximo 50.000);
- particionamento estável em `id ASC`; `<lastmod>` do índice = maior `GREATEST(modified, created)` da página;
- só `<loc>` e `<lastmod>`; `XMLWriter` em streaming (memória constante);
- `ETag` / `If-None-Match` → `304`; `X-Robots-Tag: noindex, follow`; `Cache-Control: public, max-age=3600`;
- cache em disco por página (opcionalmente `.xml.gz`), invalidado pelo plugin ao salvar/publicar/excluir artigos e categorias;
- comando `php cli/joomla.php sitemap:warmup`;
- painel administrativo (status, limpar e pré-aquecer o cache).

Requisitos: Joomla 6.0+, PHP 8.3+, MySQL 8.0+ ou MariaDB 10.4+ (usa window functions).

## Build e instalação

```bash
./build.sh                       # gera build/pkg_sitemap-<versão>.zip
php cli/joomla.php extension:install --path=/caminho/build/pkg_sitemap-1.0.0.zip
```

Ou envie o ZIP em **Sistema → Instalar → Extensões**. A instalação ativa o plugin automaticamente.

## Servidor web

O Joomla só vê `/sitemap.xml` se o servidor encaminhar `.xml` inexistente para o `index.php`.

- **Apache** (`.htaccess` padrão do Joomla não inclui `.xml`), antes do bloco de SEF:
  ```apache
  RewriteRule ^sitemap(-[a-z0-9_]+-[0-9]+)?\.xml$ index.php [L]
  ```
- **nginx**: garantir que nenhum `location` de arquivos estáticos capture `.xml` antes de
  `try_files $uri $uri/ /index.php?$args;`.

## Opções (Componentes → Sitemap XML → Opções)

| Opção | Padrão | Observação |
|---|---|---|
| URLs por arquivo | 10000 | 1 a 50.000 |
| Incluir artigos / categorias | Sim / Sim | |
| Excluir categorias | — | exclui também subcategorias e seus artigos |
| URL base | vazio | **defina em produção** (ver Segurança); obrigatória no CLI se `$live_site` estiver vazio |
| Cache em disco / validade / gzip | Sim / 86400 s / Não | cache em `cache/com_sitemap` |

## Regras de elegibilidade

- **Artigos**: `state = 1`, `access = 1`, dentro de `publish_up`/`publish_down`, sem `robots = noindex`,
  categoria e todos os ancestrais publicados, públicos e não excluídos.
- **Categorias** (`com_content`): mesma regra de ancestrais, sem `noindex`.
- Com o filtro de idioma ativo, cada idioma vê seus itens + `*`.

## CLI / cron

```bash
php cli/joomla.php sitemap:warmup --base-url=https://www.seusite.com.br [--clear]
# cron diário
0 3 * * * php /caminho/cli/joomla.php sitemap:warmup --base-url=https://www.seusite.com.br
```

## robots.txt e Google Search Console

```
Sitemap: https://www.seusite.com.br/sitemap.xml
```

1. Search Console → Indexação → Sitemaps → envie só `sitemap.xml`.
2. Confira o status "Concluído" e o total de URLs descobertas (o painel do componente mostra o esperado).
3. Inspeção de URL em algumas URLs do sitemap.
4. Teste o 304: `curl -I -H 'If-None-Match: "<etag>"' https://www.seusite.com.br/sitemap-content-1.xml`.

## Novas fontes (plugins)

Implemente `Joomla\Component\Sitemap\Administrator\Source\SourceInterface` (ou estenda `AbstractDatabaseSource`)
e registre no evento `onSitemapRegisterSources` (plugins dos grupos `sitemap` ou `system`):

```php
public static function getSubscribedEvents(): array
{
    return ['onSitemapRegisterSources' => 'register'];
}

public function register(\Joomla\Event\Event $event): void
{
    $event->getArgument('registry')->register(new MinhaSource($this->getDatabase()));
}
```

O nome da fonte (`getName()`) deve ser `[a-z0-9_]+`: ele vira parte da URL e do nome do arquivo de cache.

## Segurança

Revisão feita em 11/12/2026. Resumo do modelo:

- **Entradas públicas**: `source` (`getCmd` + whitelist de fontes registradas), `page` (inteiro; fora de 1..total → 404),
  `If-None-Match`, `Accept-Encoding` (só comparados, nunca refletidos). Nenhum valor da requisição chega a SQL ou a
  caminho de arquivo.
- **SQL**: valores entram por `quote()` ou cast `(int)` (as consultas viram subconsulta em string, onde `bind()` se perderia).
- **Dados expostos**: só itens públicos e publicados (mesmas regras que o frontend do Joomla aplica a visitantes).
- **Admin**: ações com token CSRF (`checkToken`) e ACL `core.manage`; opções com `core.admin`/`core.options`;
  saídas do template escapadas.
- **Carga**: o resumo das páginas fica em cache por 300 s (hits anônimos, inclusive 304/404, não varrem a tabela);
  regeneração com trava por arquivo (sem tempestade de regeneração quando o cache vence).

Riscos conhecidos e mitigação:

1. **Host header** — com "URL base" vazia, as URLs usam o host da requisição. Se o servidor aceitar qualquer `Host`
   (vhost padrão), um atacante obtém um sitemap com o host dele e força regeneração do cache. **Defina "URL base"
   em produção** e restrinja o vhost aos domínios do site.
2. `cache/com_sitemap/` é legível via HTTP (como todo `cache/` do Joomla). Contém só dados públicos.
3. Fontes de terceiros (plugins) são código confiável: o componente não sandboxa a SQL delas.
4. Alterações feitas direto no banco (sem os models do Joomla) aparecem em até 300 s, ou na hora com "Limpar cache".

## Limitações

- Multi-idioma: o warmup pelo admin/CLI gera a versão sem filtro de idioma; as versões por idioma são geradas na
  primeira requisição de cada idioma.
- Mudança de alias de **item de menu** não muda o ETag: use "Limpar cache" depois de alterar menus.
- Namespace `Joomla\Component\Sitemap` (pedido do projeto) fica no espaço do core; um eventual `com_sitemap` oficial colidiria.

# pkg_sitemap — XML Sitemap for Joomla 6

[![Version](https://img.shields.io/badge/version-1.0.1-blue)](pkg_sitemap.xml)
[![Joomla](https://img.shields.io/badge/Joomla-6.x-5091CD?logo=joomla&logoColor=white)](https://www.joomla.org/)
[![PHP](https://img.shields.io/badge/PHP-%E2%89%A58.3-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-%E2%89%A58.0-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![MariaDB](https://img.shields.io/badge/MariaDB-%E2%89%A510.4-003545?logo=mariadb&logoColor=white)](https://mariadb.org/)
[![License: GPL v2+](https://img.shields.io/badge/license-GPL--2.0--or--later-green)](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html)
[![Sitemaps protocol](https://img.shields.io/badge/sitemaps.org-0.9-orange)](https://www.sitemaps.org/protocol.html)
[![Google Search Central](https://img.shields.io/badge/Google-Search%20Central%20ready-4285F4?logo=google&logoColor=white)](https://developers.google.com/search/docs/crawling-indexing/sitemaps/large-sitemaps)
[![i18n](https://img.shields.io/badge/i18n-pt--BR%20%7C%20en--GB-lightgrey)](com_sitemap/administrator/language)

**[Português](#português) · [English](#english)**

Joomla 6 package (`com_sitemap` + `plg_system_sitemap`) that builds Google-friendly XML sitemaps for large sites.
Pacote para Joomla 6 (`com_sitemap` + `plg_system_sitemap`) que gera sitemaps XML otimizados para o Google em sites grandes.

---

## Português

### O que a extensão faz

- Publica `/sitemap.xml` com um **índice** (`<sitemapindex>`) que aponta para as páginas do sitemap.
- Cada página `/sitemap-{fonte}-{página}.xml` tem até 10.000 URLs (configurável até 50.000).
  Ex.: `/sitemap-content-1.xml` (artigos), `/sitemap-categories-1.xml` (categorias).
- Inclui só o que um visitante pode ver: artigos e categorias publicados, públicos, dentro da data de publicação
  e sem `noindex`.
- Usa só `<loc>` e `<lastmod>` (o Google ignora `<changefreq>` e `<priority>`).
- Responde `304 Not Modified` quando nada mudou (ETag), com cache em disco e gzip opcional.
- Atualiza sozinho: ao salvar, publicar, despublicar ou excluir um artigo ou categoria, o cache afetado é renovado.
- Painel no administrador e comando de terminal para pré-gerar o cache.

### Requisitos

| Item | Versão mínima |
|---|---|
| Joomla | 6.0 |
| PHP | 8.3 |
| Banco de dados | MySQL 8.0 ou MariaDB 10.4 |
| URLs amigáveis (SEF) | recomendadas (Sistema → Configuração Global → Site) |

### 1. Obter o pacote

Gere o ZIP instalável a partir deste repositório (precisa de `bash` e `zip`):

```bash
git clone https://github.com/israelguido/joomla-sitemap.git
cd joomla-sitemap
./build.sh
# => build/pkg_sitemap-1.0.1.zip
```

### 2. Instalar

**Pelo painel (recomendado)**

1. Entre no administrador do Joomla.
2. Vá em **Sistema → Instalar → Extensões**.
3. Na aba **Enviar arquivo de pacote**, envie `pkg_sitemap-1.0.1.zip`.
4. Aguarde a mensagem de sucesso. O plugin **Sistema - Sitemap XML** é ativado automaticamente.

**Pelo terminal**

```bash
php cli/joomla.php extension:install --path=/caminho/para/pkg_sitemap-1.0.1.zip
```

### 3. Configurar o servidor web

O endereço `/sitemap.xml` não existe como arquivo; o servidor precisa entregá-lo ao `index.php` do Joomla.

**Apache** — o `.htaccess` padrão do Joomla **não** encaminha arquivos `.xml`. Adicione esta linha logo depois de
`RewriteEngine On`:

```apache
RewriteRule ^sitemap(-[a-z0-9_]+-[0-9]+)?\.xml$ index.php [L]
```

**nginx** — o bloco padrão do Joomla já funciona:

```nginx
location / {
    try_files $uri $uri/ /index.php?$args;
}
```

Só confira se nenhum `location` de arquivos estáticos (`~* \.(xml|...)$`) captura `.xml` antes dele.

### 4. Conferir se funcionou

Abra no navegador `https://www.seusite.com.br/sitemap.xml`. Você deve ver um XML com links para
`sitemap-content-1.xml` e `sitemap-categories-1.xml`. Os artigos ficam no `sitemap-content-*.xml`.

No terminal:

```bash
curl -I https://www.seusite.com.br/sitemap.xml
# HTTP/2 200
# content-type: application/xml; charset=utf-8
# x-robots-tag: noindex, follow
# etag: "..."
```

No administrador, **Componentes → Sitemap XML** mostra a URL do índice, quantas URLs cada fonte tem e o estado do
cache. Compare o número de artigos com o que você espera.

### 5. Ajustar as opções

**Componentes → Sitemap XML → Opções**

| Opção | Padrão | Quando mudar |
|---|---|---|
| URLs por arquivo | 10.000 | Raramente. Máximo 50.000 (limite do Google). |
| Incluir artigos / categorias | Sim / Sim | Desligue o que não quiser no sitemap. |
| Excluir categorias | nenhuma | Categorias escolhidas, suas subcategorias e seus artigos saem do sitemap. Útil para "Uncategorised" e categorias sem item de menu. |
| URL base | vazio | **Preencha em produção** com o endereço oficial (ex.: `https://www.seusite.com.br`). |
| Cache em disco | Sim | Mantenha ligado. |
| Validade do cache | 86.400 s (24 h) | Tempo máximo de um arquivo em cache. |
| Gravar compactado (gzip) | Não | Ligue para economizar banda (o Googlebot aceita gzip). |

### 6. robots.txt

Acrescente ao final do `robots.txt` do site:

```
Sitemap: https://www.seusite.com.br/sitemap.xml
```

### 7. Google Search Console

1. Abra o [Google Search Console](https://search.google.com/search-console) e selecione o site.
2. Vá em **Indexação → Sitemaps**.
3. Em "Adicionar um novo sitemap", digite `sitemap.xml` e clique em **Enviar**. Envie só o índice; as páginas são
   descobertas por ele.
4. Aguarde o status **Concluído** e confira o total de URLs descobertas.
5. Use a **Inspeção de URL** em alguns endereços do sitemap para confirmar que podem ser indexados.

### 8. Pré-gerar o cache (opcional, para sites grandes)

```bash
php cli/joomla.php sitemap:warmup --base-url=https://www.seusite.com.br
php cli/joomla.php sitemap:warmup --base-url=https://www.seusite.com.br --clear   # apaga e gera tudo de novo
```

Cron diário às 3h:

```
0 3 * * * php /caminho/do/site/cli/joomla.php sitemap:warmup --base-url=https://www.seusite.com.br
```

O botão **Pré-aquecer cache** no painel faz o mesmo.

### Solução de problemas

| Sintoma | Causa provável | Solução |
|---|---|---|
| `/sitemap.xml` mostra a página 404 do servidor (não do Joomla) | O servidor não encaminha `.xml` ao `index.php` | Faça o passo 3. |
| `/sitemap.xml` mostra a página 404 do Joomla | Plugin desativado | **Sistema → Plugins → "Sistema - Sitemap XML"** → ativar. |
| URLs com domínio errado (ex.: `localhost`) | "URL base" vazia | Preencha **URL base** nas opções. |
| `sitemap:warmup` pede `--base-url` | O terminal não sabe o domínio do site | Use `--base-url` ou preencha **URL base**. |
| Categorias com URL `/component/content/category/...` | A categoria não tem item de menu | Crie um item de menu para ela ou use **Excluir categorias**. |
| Mudei menus/aliases e o sitemap não mudou | Alteração de menu não invalida o cache | Clique em **Limpar cache** no painel. |
| Artigo novo não aparece | Artigo não público, fora da data de publicação ou com `noindex` | Confira estado, acesso "Público", datas e campo Robots. |

### Atualizar e desinstalar

- **Atualizar**: instale o ZIP da nova versão por cima. As opções são mantidas.
- **Desinstalar**: **Sistema → Gerenciar → Extensões**, procure **pkg_sitemap** e desinstale o *pacote*
  (remove o componente, o plugin e o cache em `cache/com_sitemap`).

### Para desenvolvedores: novas fontes

Implemente `IsraelGuido\Component\Sitemap\Administrator\Source\SourceInterface` (ou estenda `AbstractDatabaseSource`)
e registre a fonte num plugin dos grupos `sitemap` ou `system`:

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

O nome da fonte (`getName()`) deve usar só `[a-z0-9_]`: ele vira parte da URL (`/sitemap-{nome}-1.xml`).

### Segurança

- Nenhum valor vindo da requisição chega ao SQL ou a caminhos de arquivo; fonte e página são validadas (fora do
  intervalo → 404).
- Só itens visíveis para visitantes entram no sitemap.
- Ações do painel exigem token CSRF e permissão `core.manage`.
- O resumo das páginas fica em cache por 5 minutos e a geração usa trava por arquivo, para que acessos repetidos
  não sobrecarreguem o banco.
- **Preencha "URL base" em produção**: sem ela, as URLs usam o domínio informado na requisição (cabeçalho `Host`).
- A pasta `cache/com_sitemap/` pode ser lida pela web, como todo o `cache/` do Joomla; contém só dados públicos.

### Limitações conhecidas

- Com o filtro de idiomas ativo, o pré-aquecimento pelo painel/terminal gera só a versão sem filtro; as versões por
  idioma são geradas no primeiro acesso de cada idioma.
- Alterar alias de item de menu não é detectado automaticamente: use **Limpar cache**.

### Licença

GNU General Public License versão 2 ou posterior.

---

## English

### What it does

- Serves `/sitemap.xml` as a **sitemap index** (`<sitemapindex>`) pointing to the sitemap pages.
- Each page `/sitemap-{source}-{page}.xml` holds up to 10,000 URLs (configurable up to 50,000).
  E.g. `/sitemap-content-1.xml` (articles), `/sitemap-categories-1.xml` (categories).
- Lists only what a guest can see: published, public articles and categories, within their publishing dates and
  without `noindex`.
- Emits only `<loc>` and `<lastmod>` (Google ignores `<changefreq>` and `<priority>`).
- Answers `304 Not Modified` when nothing changed (ETag), with disk cache and optional gzip.
- Keeps itself up to date: saving, publishing, unpublishing or deleting an article or category refreshes the
  affected cache.
- Admin dashboard and a CLI command to pre-build the cache.

### Requirements

| Item | Minimum version |
|---|---|
| Joomla | 6.0 |
| PHP | 8.3 |
| Database | MySQL 8.0 or MariaDB 10.4 |
| Search Engine Friendly URLs | recommended (System → Global Configuration → Site) |

### 1. Get the package

Build the installable ZIP from this repository (requires `bash` and `zip`):

```bash
git clone https://github.com/israelguido/joomla-sitemap.git
cd joomla-sitemap
./build.sh
# => build/pkg_sitemap-1.0.1.zip
```

### 2. Install

**From the administrator (recommended)**

1. Log in to the Joomla administrator.
2. Go to **System → Install → Extensions**.
3. On the **Upload Package File** tab, upload `pkg_sitemap-1.0.1.zip`.
4. Wait for the success message. The **System - XML Sitemap** plugin is enabled automatically.

**From the command line**

```bash
php cli/joomla.php extension:install --path=/path/to/pkg_sitemap-1.0.1.zip
```

### 3. Configure the web server

`/sitemap.xml` is not a real file; the server must hand it over to Joomla's `index.php`.

**Apache** — Joomla's default `.htaccess` does **not** route `.xml` files. Add this line right after
`RewriteEngine On`:

```apache
RewriteRule ^sitemap(-[a-z0-9_]+-[0-9]+)?\.xml$ index.php [L]
```

**nginx** — Joomla's default block already works:

```nginx
location / {
    try_files $uri $uri/ /index.php?$args;
}
```

Just make sure no static-file `location` (`~* \.(xml|...)$`) catches `.xml` before it.

### 4. Check that it works

Open `https://www.yoursite.com/sitemap.xml` in a browser. You should see XML linking to `sitemap-content-1.xml` and
`sitemap-categories-1.xml`. Articles are in `sitemap-content-*.xml`.

From a terminal:

```bash
curl -I https://www.yoursite.com/sitemap.xml
# HTTP/2 200
# content-type: application/xml; charset=utf-8
# x-robots-tag: noindex, follow
# etag: "..."
```

In the administrator, **Components → XML Sitemap** shows the index URL, how many URLs each source has and the cache
status. Compare the article count with what you expect.

### 5. Adjust the options

**Components → XML Sitemap → Options**

| Option | Default | When to change |
|---|---|---|
| URLs per file | 10,000 | Rarely. Maximum 50,000 (Google's limit). |
| Include articles / categories | Yes / Yes | Turn off what you don't want in the sitemap. |
| Exclude categories | none | Selected categories, their subcategories and their articles are left out. Useful for "Uncategorised" and categories without a menu item. |
| Base URL | empty | **Fill it in on production** with the official address (e.g. `https://www.yoursite.com`). |
| Disk cache | Yes | Keep it on. |
| Cache lifetime | 86,400 s (24 h) | Maximum age of a cached file. |
| Store compressed (gzip) | No | Turn on to save bandwidth (Googlebot accepts gzip). |

### 6. robots.txt

Add to the end of the site's `robots.txt`:

```
Sitemap: https://www.yoursite.com/sitemap.xml
```

### 7. Google Search Console

1. Open [Google Search Console](https://search.google.com/search-console) and select the property.
2. Go to **Indexing → Sitemaps**.
3. Under "Add a new sitemap", type `sitemap.xml` and click **Submit**. Submit only the index; the pages are
   discovered through it.
4. Wait for the **Success** status and check the number of discovered URLs.
5. Use **URL Inspection** on a few sitemap URLs to confirm they can be indexed.

### 8. Pre-build the cache (optional, for large sites)

```bash
php cli/joomla.php sitemap:warmup --base-url=https://www.yoursite.com
php cli/joomla.php sitemap:warmup --base-url=https://www.yoursite.com --clear   # wipe and rebuild everything
```

Daily cron at 3 a.m.:

```
0 3 * * * php /path/to/site/cli/joomla.php sitemap:warmup --base-url=https://www.yoursite.com
```

The **Warm up cache** button in the dashboard does the same.

### Troubleshooting

| Symptom | Likely cause | Fix |
|---|---|---|
| `/sitemap.xml` shows the web server's 404 page (not Joomla's) | The server doesn't route `.xml` to `index.php` | Do step 3. |
| `/sitemap.xml` shows Joomla's 404 page | Plugin disabled | **System → Plugins → "System - XML Sitemap"** → enable. |
| URLs with the wrong domain (e.g. `localhost`) | Empty "Base URL" | Fill in **Base URL** in Options. |
| `sitemap:warmup` asks for `--base-url` | The CLI doesn't know the site's domain | Pass `--base-url` or fill in **Base URL**. |
| Categories with `/component/content/category/...` URLs | The category has no menu item | Create a menu item for it or use **Exclude categories**. |
| Changed menus/aliases and the sitemap didn't change | Menu changes don't invalidate the cache | Click **Clear cache** in the dashboard. |
| A new article doesn't show up | Not public, outside its publishing dates, or `noindex` | Check state, "Public" access, dates and the Robots field. |

### Update and uninstall

- **Update**: install the new version's ZIP over the old one. Options are kept.
- **Uninstall**: **System → Manage → Extensions**, search for **pkg_sitemap** and uninstall the *package*
  (removes the component, the plugin and the cache in `cache/com_sitemap`).

### For developers: new sources

Implement `IsraelGuido\Component\Sitemap\Administrator\Source\SourceInterface` (or extend `AbstractDatabaseSource`)
and register it from a plugin in the `sitemap` or `system` group:

```php
public static function getSubscribedEvents(): array
{
    return ['onSitemapRegisterSources' => 'register'];
}

public function register(\Joomla\Event\Event $event): void
{
    $event->getArgument('registry')->register(new MySource($this->getDatabase()));
}
```

The source name (`getName()`) must use only `[a-z0-9_]`: it becomes part of the URL (`/sitemap-{name}-1.xml`).

### Security

- No request value reaches SQL or file paths; source and page are validated (out of range → 404).
- Only items visible to guests are listed.
- Dashboard actions require a CSRF token and the `core.manage` permission.
- The page summary is cached for 5 minutes and generation uses a per-file lock, so repeated hits can't overload the
  database.
- **Fill in "Base URL" on production**: without it, URLs use the domain sent in the request (`Host` header).
- `cache/com_sitemap/` is readable over the web, like all of Joomla's `cache/`; it holds public data only.

### Known limitations

- With the language filter enabled, warm-up from the dashboard/CLI builds only the unfiltered version; per-language
  versions are built on the first request for each language.
- Menu item alias changes are not detected automatically: use **Clear cache**.

### License

GNU General Public License version 2 or later.

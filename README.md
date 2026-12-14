# BV Tecnologias

Site institucional da BV Tecnologias (criação de sites e soluções personalizadas).
PHP + SQLite, sem build. Não precisa configurar banco de dados.

## Estrutura

- `site/`: arquivos publicados em `public_html` na Hostinger
- `site/admin/`: painel (estatísticas, portfólio, configurações, conta)
- `site/api/track.php`: coleta anônima de visitas (sem cookies, sem IP)
- `site/inc/`: núcleo em PHP (bloqueado para acesso direto)
- O banco `site.sqlite` fica em `/domains/bvtech.site/bv-dados/` (fora do `public_html`);
  se não der para criar lá, fica em `site/dados/` (bloqueado pelo `.htaccess`)
- Imagens enviadas pelo painel ficam em `site/uploads/` e não estão no repositório

## Painel

Acesse `https://bvtech.site/admin/`. No primeiro acesso a página pede para criar
o usuário e a senha do administrador (só pode ser criado uma vez).
- `.github/workflows/deploy.yml`: deploy automático via FTP a cada push na `main`

O deploy envia para a pasta onde a conta FTP entra (na Hostinger, já é o `public_html`).

## Secrets do GitHub (Settings → Secrets and variables → Actions)

| Nome | Valor |
|---|---|
| `FTP_SERVER` | IP do FTP, sem `ftp://` |
| `FTP_USERNAME` | usuário FTP |
| `FTP_PASSWORD` | senha FTP |
| `FTP_PORT` | `21` |

## Ver localmente

```bash
cd site && php -S localhost:8000
```

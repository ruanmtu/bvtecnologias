# BV Tecnologias

Site institucional da BV Tecnologias (criação de sites e soluções personalizadas).
HTML, CSS e JavaScript puros, sem build.

## Estrutura

- `site/`: arquivos publicados em `public_html` na Hostinger
- `site/js/config.js`: número do WhatsApp e mensagem padrão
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
cd site && python3 -m http.server 8000
```

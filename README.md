# Coluna do Fla (WordPress Theme + Widgets)

Este repositório mantém **somente o `wp-content/`** (tema, assets e widgets). O core do WordPress **não** faz parte do repo por design.

## Requisitos
- PHP 8.x
- MySQL/MariaDB
- Apache/Nginx
- WordPress instalado (core)

## Instalação local (WAMP/MAMP/XAMPP)
1. Instale o WordPress normalmente no seu servidor local.
2. Clone este repositório dentro da pasta do site:
   ```bash
   git clone git@github.com:thaisantos-l/colunafla.git
   ```
3. Garanta que o `wp-content/` do WordPress use os arquivos deste repo:
   - Se o WordPress já existe, **substitua o `wp-content/`** pelo do repositório.
4. Configure o banco e o `wp-config.php` do WordPress (fora do repo).
5. Ative o tema **colunafla** em `Aparência > Temas`.
6. Crie uma página usando o template **Página Widget**.
7. Em `Aparência > Widgets`, adicione:
   - **Coluna do Fla - Tabela do Brasileirão**
   - **Coluna do Fla - Últimos e Próximos Jogos**

## Instalação em hospedagem/cloud
1. Instale o WordPress no servidor (core oficial).
2. Envie o `wp-content/` deste repositório para o servidor (FTP/SFTP/Git deploy).
3. Ajuste `wp-config.php` com as credenciais do banco e `WP_HOME`/`WP_SITEURL`.
4. Ative o tema **colunafla**.
5. Configure as páginas widgetizadas no painel.

## Fonte de dados
Os widgets consomem o JSON de ranking/jogos (configurável no widget):
```
https://colunadofla.com/?recalculate_championship_rankings=brasileirao
```

## Estrutura
- `wp-content/themes/colunafla/`
  - `inc/widgets/` ? widgets, API e endpoints REST/AJAX
  - `inc/core/` ? enfileiramento de assets e sidebars
  - `assets/` ? CSS/JS do front

## Observações
- O repositório **não** contém `wp-admin`, `wp-includes` ou arquivos da raiz do WordPress.
- O cache dos widgets usa transients (HTML pré-renderizado para performance).

# ROS Assessoria — site

Site institucional de rosassessoria.com.br (HTML estático).

- `index.html` — página principal
- `img/` — imagens

Cada push na branch `main` é publicado automaticamente na Hostinger.

## Segurança

- `.htaccess` (raiz): cabeçalhos de segurança (CSP, HSTS, nosniff, X-Frame-Options, Referrer-Policy,
  Permissions-Policy) e bloqueio de arquivos ocultos, backups, logs e dados.
- Sem scripts, fontes ou rastreadores de terceiros: fontes em `fonts/` (licença SIL OFL), jsPDF em `js/`.
  Todo JavaScript fica em arquivos `.js` (a CSP não aceita script dentro do HTML).
- `/painel`: senha com Argon2id (mínimo 15 caracteres, bloqueio de senhas óbvias), verificação em
  duas etapas opcional (TOTP), limite de tentativas por IP e geral, sessão com expiração,
  CSRF e checagem de origem, registro de atividade (`ros-dados/seguranca.log`, 12 meses).
- Dados (leads, acesso, registros) ficam em `domains/rosassessoria.com.br/ros-dados/`, fora da pasta pública.
- O repositório é público: nunca commitar senhas, códigos ou chaves.

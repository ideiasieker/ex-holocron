# Holocron

ERP e CRM para escritório de advocacia. Primeira instalação: Djuric Advocacia. Versão 0.1.

Regras do projeto, convenções e decisões: `CLAUDE.md` e a pasta `docs/`.

## Ambientes

Não há ambiente local de referência. O sistema roda no VPS, pelo EasyPanel:

| Ambiente | Endereço | Branch | Deploy |
|---|---|---|---|
| Testes (`holocron-dev`) | https://holocron-dev.djuricadvocacia.com.br | `develop` | Automático a cada push |
| Produção (`holocron-prod`) | https://holocron.djuricadvocacia.com.br | `main` | Manual, depois do backup |

Fluxo de publicação, backups e infraestrutura: `docs/infraestrutura-vps.md`.

## Serviços

Todos usam a mesma imagem (`Dockerfile`). O papel de cada um é definido pelo comando e pela variável `CONTAINER_ROLE`.

| Serviço | Comando | `CONTAINER_ROLE` | Função |
|---|---|---|---|
| `app` | padrão da imagem (Nginx + PHP-FPM) | `web` | Site. Roda as migrações no deploy (`AUTORUN_ENABLED=true`). |
| `worker` | `php artisan queue:work --tries=3 --max-time=3600` | `worker` | Fila (driver `database`): auditoria, workflows e tarefas em segundo plano. |
| `reverb` | `php artisan reverb:start --host=0.0.0.0 --port=8080` | `reverb` | WebSocket. |
| `db` | MySQL 8.4 | — | Banco principal do ambiente. |

O banco de auditoria é um MySQL remoto (conexão `auditoria`), único para os dois ambientes.

## Variáveis de ambiente

Lista completa em `.env.example`. Segredos ficam só no `.env` de cada serviço, no EasyPanel.

## Testes

Os testes automatizados rodam com SQLite em memória (`phpunit.xml`):

```
php artisan test --compact
```

Testes de funcionamento (navegador, fila, WebSocket) são feitos no ambiente de testes.

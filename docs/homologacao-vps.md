# Acesso à homologação na VPS

O serviço `dubay-web-homolog.service` inicia no boot, escuta em `127.0.0.1:8086` e executa o Laravel com `APP_ENV=staging`, debug desligado e mock oficial. O código inicial veio do commit `122751cc171521ce419c900ca12ba57f628a5466`. A adaptação de acesso mora somente nesta instalação.

Na estação de trabalho, substitua `usuario@VPS` pelo mesmo endereço e usuário usados para administrar a VPS por SSH.

```bash
ssh -N -o ExitOnForwardFailure=yes -L 127.0.0.1:8086:127.0.0.1:8086 usuario@VPS
```

Com o túnel aberto, visite [Painel administrativo](http://127.0.0.1:8086/admin/dashboard). O navegador solicita autenticação. O administrador da VPS pode consultar o usuário e a senha inicial em `[arquivo privado de credenciais]`, protegido com modo 0600. A senha deve ser compartilhada com o supervisor por canal privado. O usuário do SSH e o usuário do painel são independentes.

O acesso ao painel exige credenciais da conta administrativa configurada. O túnel usa o SSH existente da VPS. A interface e a API de dados do módulo usam o banco e os arquivos simulados desta instalação. Para conferir o serviço, use `systemctl status dubay-web-homolog.service`. Para encerrá-lo e remover a inicialização automática, use `systemctl disable --now dubay-web-homolog.service`.

O servidor PHP embutido está reservado à homologação via túnel. A publicação pública exigiria um servidor de aplicação adequado, HTTPS e autorização formal de usuários e escopos.

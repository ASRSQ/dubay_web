# DUB-003 — Procedimento de implantação e reversão

Destino confirmado pelo supervisor `https://dubay-web.spacesolutionsce.com/`. O aceite da etapa 9 e a confirmação de DNS, conectividade pública e certificado condicionam o corte. Este roteiro prepara a mudança para o operador autorizado. Confirme com o titular a política de acesso administrativo, as publicações aprovadas e a janela de mudança. A homologação existente em `127.0.0.1:8086` continua disponível pelo túnel atual. A revisão das sessões do AppBarber é um impedimento operacional documentado na [etapa 9](dubay-003-etapa-9.md).

## Entrega controlada da exportação

1. O responsável pelas publicações deve disponibilizar `indicadores-reais-v1.json` no diretório sanitizado dedicado ao consumidor. O exportador analisado publica a versão reduzida `financeiro-v1.json` para o Laravel. A entrega controlada da versão completa ainda precisa ser aprovada e preparada pelo responsável. Use a completa para o dashboard e a reduzida para o diagnóstico.
2. O publicador deve ser o único escritor no diretório de entregas. O processo PHP deve ter leitura apenas do catálogo aprovado, com acesso ao diretório e aos arquivos restrito ao grupo autorizado. A publicação reduzida atual usa modo `0640` e troca atômica. Preserve as proteções do sistema e verifique com o usuário efetivo do pool que os caminhos originais do scraper, perfis, credenciais e dados brutos continuam fora do alcance da aplicação.
3. Antes do corte, valide o arquivo candidato com o mesmo código e identidade do consumidor. Use uma configuração de validação isolada que selecione o driver real e aponte para o candidato. `php artisan dubay:validate-export` verifica estrutura, unidades e presença da seção de cobertura e retorna código de saída 0 quando compatível. Ele imprime apenas o resultado estrutural. A conferência de atualidade, cobertura e conciliação exige o roteiro manual.
4. O publicador deve preparar o temporário no mesmo sistema de arquivos, aplicar a propriedade e o modo aprovados, concluir a escrita e substituir o destino atomicamente. Antes da troca, preserve a última publicação válida no mecanismo autorizado do publicador. Em caso de falha na geração ou validação, mantenha a publicação anterior. O Laravel lê o caminho configurado e retorna 503 se o arquivo publicado for ilegível ou inválido.

## Preparar a versão e o pool PHP

1. Registre a versão candidata, os testes, os assets compilados, o operador responsável e a versão anterior recuperável. Prepare cópias restritas do estado necessário para reversão, incluindo a cópia consistente do SQLite da aplicação, configuração e releases. A referência de produção e a de homologação devem ter configurações, bancos e caminhos próprios.
2. Prepare um pool PHP 8.3-FPM dedicado, com o usuário de serviço `dubay-web` e socket Unix acessível ao Nginx. Use o caminho efetivo do socket no virtual host. Os diretórios graváveis da aplicação ficam limitados a `storage`, `bootstrap/cache` e às áreas operacionais aprovadas, incluindo o banco da aplicação quando usado. Confirme extensões, incluindo PDO SQLite, e as restrições de leitura e escrita que valem para o processo FPM.
3. Configure as variáveis por canal privado. Use `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://dubay-web.spacesolutionsce.com`, `DUBAY_DATA_DRIVER=real`, `DUBAY_REAL_EXPORT_PATH` para a publicação completa e `DUBAY_DIAGNOSTICS_FINANCIAL_PATH` para a reduzida. A conta autorizada deve corresponder a `DUBAY_PRODUCTION_ADMIN_EMAIL` e existir no banco aprovado. Deixe `DUBAY_DIAGNOSTICS_OPERATION_PATH` sem configuração até a aprovação específica da exposição do monitor operacional. Preserve as regras de sessão existentes e use um cache apropriado ao serviço para que o limite de requisições persista entre processos.
4. Mantenha `DUBAY_PRODUCTION_ENABLED=false` durante a preparação. A habilitação requer aceite do trilho manual e autorização de implantação. Gere os caches Laravel com a configuração da versão candidata. Quando a flag aprovada mudar, regenere configuração e rotas no contexto da release e confira `php artisan route:list --path=admin`. O middleware reavalia a flag, o driver e o HTTPS em cada requisição. A troca da flag requer atualização do cache de configuração.

No código, `real` é o padrão quando `APP_ENV=production`. Uma definição explícita de `DUBAY_DATA_DRIVER` tem precedência. Confirme que a configuração efetiva de produção usa `real` e que o processo consegue ler a exportação completa antes de considerar concluído o ponto 4 da seção 9.

## Nginx, DNS e HTTPS

O DNS A já respondeu com `173.249.27.52`. A evidência pública registrou HTTP 200 sem redirecionamento e um certificado de `racha.spacesolutionsce.com` na porta 443. Trate apenas o virtual host de `dubay-web.spacesolutionsce.com`. Preserve o outro site, suas configurações, sua linhagem de certificado e o DNS já confirmado.

1. Inspecione as configurações já carregadas e confirme o hostname, as portas e o socket. Prepare um virtual host dedicado. Aponte `root` exclusivamente para `public/` da versão ativa. Use o front controller Laravel, bloqueie arquivos ocultos e mantenha explícita a exceção ACME conforme o método escolhido. Encaminhe PHP apenas ao front controller, com o parâmetro `HTTPS` efetivo no FastCGI e o cabeçalho `Authorization` disponível ao guard existente.

   Exemplo de trechos do virtual host HTTPS. Substitua os caminhos e valide sua compatibilidade com os includes da VPS antes de aplicar.

   ```nginx
   server_name dubay-web.spacesolutionsce.com;
   root /caminho/aprovado/dubay/current/public;
   index index.php;

   location / {
       try_files $uri $uri/ /index.php?$query_string;
   }
   location = /index.php {
       internal;
       include fastcgi_params;
       fastcgi_param SCRIPT_FILENAME $realpath_root/index.php;
       fastcgi_param HTTPS $https if_not_empty;
       fastcgi_param HTTP_AUTHORIZATION $http_authorization;
       fastcgi_pass unix:/caminho/aprovado/dubay-web.sock;
   }
   location ~ \.php(?:/|$) { return 404; }
   location ~ /\.(?!well-known(?:/|$)) { return 404; }
   ```

2. Valide o novo host com `nginx -t` e planeje a recarga autorizada. Teste o hostname com resolução local controlada e `/up`, usando HTTP somente para a verificação de roteamento ou ACME. O titular deve confirmar os registros existentes, aplicar o registro `A` para o IPv4 confirmado e publicar `AAAA` apenas se o IPv6 do serviço for verificado. Registre valores anteriores e TTL para reversão.
3. Após autorização específica, habilite a exceção ACME no virtual host HTTP da Dubay, com o webroot aprovado. Valide o Nginx antes de recarregar. Use `certonly --webroot` com o nome da linhagem e o domínio exclusivos da Dubay. Caso o nome da linhagem já exista, confirme que ela atende exclusivamente a esse hostname antes de prosseguir. No virtual host HTTPS da Dubay, configure os arquivos `fullchain.pem` e `privkey.pem` da linhagem emitida. Preserve a exceção ACME no HTTP e configure o redirecionamento das demais requisições para `https://dubay-web.spacesolutionsce.com$request_uri`. Valide novamente o Nginx, confirme a cadeia, o hostname, o redirecionamento e a renovação da linhagem dedicada. Verifique se o Laravel reconhece o HTTPS. Credenciais administrativas devem circular apenas em conexões HTTPS ou no túnel aprovado do candidato.
4. Após autorização, ative a flag, atualize os caches Laravel e faça a verificação de uma rede externa. Confira `/up`, autenticação, limite de requisições, `Cache-Control: private, no-store`, as duas páginas administrativas, a seção financeira e os estados de atualização. Teste o redirecionamento HTTP e confirme que `127.0.0.1:8086` e os demais serviços continuam operando conforme o estado anterior. `/up` verifica a saúde do Laravel. A publicação exige validação estrutural e conferência de atualidade próprias.

## Aceite do isolamento e corte da release

Evidências informadas pelo responsável: worker `dubay-web`, UID 995, GID 986, `CapEff` zero e socket exclusivo ativo. As duas exportações sanitizadas permitem leitura e bloqueiam escrita. A ACL nega acesso de `dubay-web` ao scraper. Preserve essas evidências e não repita a inspeção já aprovada.

Para a validação privada restante, use somente um mecanismo de diagnóstico aprovado que já execute no worker do socket da Dubay. Consulte os predicados PHP `is_readable` e `is_writable` para os dois arquivos sanitizados em `/home/dubay_diagnostico_export`. Confira a escrita autorizada em `storage` e `bootstrap/cache` da release ativa e a negação de acesso a `/home/dubay_scrap` e a outros caminhos de isolamento já aprovados, usando apenas os predicados de acesso. Não abra arquivos de outras aplicações ou perfis. Registre somente aprovação ou falha. O endereço ou mecanismo privado aprovado não consta no workspace. Até o operador indicar esse canal e registrar os resultados no FPM, o aceite do isolamento permanece pendente.

1. **Operador autorizado.** Com a flag de produção desligada, valide a configuração do PHP 8.3-FPM e do Nginx com `php-fpm8.3 -t` e `nginx -t`. Confirme que o virtual host da Dubay usa o socket dedicado e que os workers efetivos usam a identidade `dubay-web`. Registre a identidade, o socket e as restrições efetivas do pool sem publicar a configuração completa.
2. No contexto efetivo do FPM, com mecanismo de diagnóstico privado aprovado pelo operador, confirme leitura das exportações sanitizadas, ausência de escrita nelas e acesso às áreas operacionais permitidas da aplicação. Confirme a negação de acesso ao scraper, aos perfis e aos demais projetos consultando apenas permissões, sem abrir seus arquivos. O teste pelo PHP CLI e a resposta de `/up` não demonstram isolamento do pool. Registre somente sucesso ou falha por verificação. Mantenha a flag desligada se o contexto efetivo não puder ser verificado.
3. Antes do corte, registre a release exata, a versão anterior recuperável, o backup consistente aprovado, a configuração privada preservada e o procedimento de reversão acordado. Confirme os assets da release, a estrutura da exportação real, o aceite financeiro e operacional da etapa 9 e a aprovação do supervisor. Preserve o SQLite e a homologação na porta 8086. Esta entrega não requer migrações.
4. Promova a release pelo mecanismo autorizado. Habilite a flag somente no destino aprovado e execute `php artisan config:cache`, `php artisan route:cache` e `php artisan route:list --path=admin` no contexto da release ativa. Faça a verificação externa prevista acima. Se falhar uma condição de acesso, integridade ou isolamento, interrompa o corte e aplique a reversão aprovada.

## Reversão

- **Gatilhos.** Reverter diante de exposição sem autenticação, falha de TLS, números incorretos, erro persistente nas páginas ou impacto em outros serviços.
- **Aplicação.** Para interromper o acesso público, desabilite a flag na configuração efetiva e atualize os caches. Se necessário, restaure a release e a configuração aprovadas. Confirme que rotas públicas ficam bloqueadas quando desabilitadas e mantenha o acesso autorizado de homologação. Versões recuperáveis em produção devem usar uma fonte real aprovada ou deixar o painel desabilitado.
- **Dados.** O responsável pelo publicador pode promover a última versão válida pelo mecanismo de troca atômica. Revalide a estrutura e a atualidade. Preserve a publicação problemática para análise em área privada, conforme a política operacional.
- **Servidor e DNS.** Se for necessário retirar o virtual host, restaure apenas as configurações afetadas, revalide com `nginx -t` e faça a recarga autorizada. Combine a restauração do DNS com o titular e considere o TTL. Confirme as duas rotas no estado esperado e o funcionamento dos serviços preexistentes.

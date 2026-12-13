# DUB-003 — Estado da entrega e roteiro de aceite

Este é o checklist da DUB-003 no repositório, derivado da seção de entrega de `IMPLANTACAO_DUBAY_SUBDOMINIO.md` do pacote autorizado e atualizado para o dashboard com dados reais. O documento de origem permanece somente para leitura. **Concluído** indica implementação ou verificação local. **Parcial** indica que há implementação ou evidência documental, com validação operacional pendente.

## Checklist

| Item | Estado | Evidência ou próximo ponto de verificação |
|---|---|---|
| Contrato v1, provedor real e integração das seis rubricas | Concluído | Leitura dos contratos e do exportador, testes com fixtures completas e reduzidas, validação em centavos e proteção contra fallback. |
| Seção financeira, filtros por competência e unidade e visão de todas as unidades | Concluído | Rubricas diárias em tabelas por unidade. Seções da DUB-001 preservadas e KPIs comerciais sem fonte real validada sinalizados como indisponíveis. |
| Autenticação, HTTPS, limitação de requisições e cache privado | Parcial | Rotas preparadas atrás de flag e testes de aplicação com HTTPS sintético. Política e conta administrativa precisam de aceite, além de verificação pelo Nginx e FPM no destino. |
| Diagnóstico financeiro e monitor de coleta | Parcial | Fluxo existente preservado e verificado com fixture financeira. Publicação reduzida e acesso devem ser validados no destino. Telemetria operacional em produção depende de aprovação. |
| Disponibilização da exportação completa e saúde da fonte | Parcial | Configuração do caminho, comando de validação estrutural e handoff documentados. A publicação autorizada, as permissões e o mecanismo da última versão válida precisam ser confirmados no destino. |
| Cobertura histórica desde 01/12 e reconciliação | Parcial | Evidência documental de 01 a 07/12 e amostras financeiras positivas de novembro. A série diária, o restante do período e dois períodos fechados para aceite permanecem pendentes. |
| Testes automatizados, build e revisão do Git | Concluído | Suíte isolada, build e revisão do diff. O Pint dos arquivos da entrega passa. O Pint geral sinaliza estilo preexistente em `app/Models/User.php`, `bootstrap/providers.php`, `config/auth.php` e `database/factories/UserFactory.php`. |
| Procedimento de Nginx, PHP-FPM, DNS, HTTPS e reversão | Concluído | Runbook preparado com pré-requisitos, validações e reversão. |
| URL do painel e do diagnóstico em HTTPS com acesso administrativo | Pendente | Depende da aprovação de publicação, configuração do destino e conferência externa. |
| Evidência de DNS, certificado, renovação, isolamento do pool e teste externo | Parcial | DNS A em `173.249.27.52`. Após a correção, o responsável informou HTTP 301, HTTPS `/up` 200, Racha 401 e renovação TLS simulada aprovada. Confirmou também worker `dubay-web` (UID 995, GID 986, `CapEff` zero), socket exclusivo ativo, leitura permitida e escrita bloqueada nas duas exportações e ACL negando acesso ao scraper. Restam a validação privada no worker e o aceite externo da release definitiva. |
| Backup, lista final do que será implantado e verificação dos serviços existentes | Parcial | Alterações locais rastreáveis e procedimento pronto. Backup efetivo, versão autorizada, execução da reversão e confirmação dos serviços dependem do operador. |

[Relatório e checklist da etapa 9](dubay-003-etapa-9.md) · [Contrato do provedor](dubay-exportacao-real-v1.md) · [Runbook de implantação e reversão](dubay-003-implantacao.md) · [Guia da homologação](homologacao-vps.md)

## Procedimento único para concluir a entrega

O candidato atualizado passou no acesso, nos filtros e no controle de tentativas com `CACHE_STORE=file`. O responsável confirmou backup da configuração. O cotejo de 01 a 07/12 com as auditorias registrou 57 correspondências em centavos, 16 indisponibilidades preservadas e 11 registros não comparáveis. Para o aceite financeiro, resta a conferência independente com o AppBarber em dois períodos fechados. A revisão das sessões e a comprovação da atualização automática seguem como impedimentos operacionais. Execute apenas as verificações ainda pendentes antes de solicitar autorização do corte definitivo.

1. **Responsável pelo candidato, com acesso autorizado.** Use a prévia do [procedimento manual](dubay-003-etapa-9.md#preparação-da-atualização-do-candidato) para conferir a release. Use o diagnóstico abaixo para conferir o estado atual do candidato e as duas exportações. Forneça somente o CSV sanitizado aprovado de 01 a 07/12. Se faltar uma auditoria comparável, preserve a lacuna. A verificação do entorno local ficou impedida pela falta de acesso ao candidato, aos quatro estados systemd e às duas publicações.
2. **Supervisor e responsável pelo candidato.** Autorize o corte ou o rollback separadamente. Registre a autorização, a release, a janela e os caminhos aprovados do SQLite e do backup privado. Na janela autorizada, mantenha o candidato parado pelo mecanismo existente e siga o procedimento manual para a operação aprovada, preservando o banco e a configuração. Após a retomada autorizada, verifique a release e preserve a homologação na porta 8086.
3. **Responsável pela coleta e publicador.** Consulte passivamente os resultados dos serviços e a próxima janela. Registre a causa das falhas no canal privado autorizado. Compare as publicações antes e depois de uma janela já agendada e confirme a preservação da última dupla válida. Alterar timers, serviços ou iniciar uma coleta exige autorização própria.
4. **Operador de infraestrutura, após autorização específica.** O DNS A já respondeu com o IPv4 esperado. Confirme a configuração do virtual host dedicado ao hostname, instale o certificado correto e estabeleça o redirecionamento HTTP para HTTPS. Preserve o virtual host e o certificado do site `racha.spacesolutionsce.com`. Valide Nginx antes da recarga, confira HTTPS sem ignorar a validação do certificado e registre a renovação e a saúde dos serviços existentes.
5. **Supervisor e operador da implantação.** Autorize a publicação definitiva após o aceite da etapa 9 e a confirmação de DNS, HTTPS, autenticação e reversão. Siga o runbook com a flag de produção desligada durante a preparação. Registre os resultados da verificação externa, das duas rotas administrativas e da reversão.

```bash
# Responsável com acesso aprovado ao candidato e às publicações sanitizadas.
cd /home/dubay-dev/dubay_web
bash scripts/dubay-etapa-9-diagnostico.sh --audit /caminho/autorizado/auditorias.csv

# Antes e depois de uma janela já programada. Sem iniciar coletas.
bash scripts/dubay-etapa-9-diagnostico.sh --passive-only

# Após a retomada autorizada, repita o diagnóstico do candidato.
# bash scripts/dubay-etapa-9-diagnostico.sh --audit /caminho/autorizado/auditorias.csv
```

## Preparação do PR e dos commits

**Título do PR:** DUB-003 — Integração das rubricas reais e preparação da publicação

**Descrição do PR**

- Integra as exportações sanitizadas ao provedor Laravel e exibe seis rubricas diárias em centavos, por unidade e competência, com cobertura, estados e aviso de defasagem. Preserva o diagnóstico, a autenticação e os KPIs comerciais da DUB-001.
- Prepara o acesso de produção com flag desabilitada por padrão, HTTPS, autenticação administrativa e driver real. Documenta a preparação do pool, as verificações no destino e a reversão.
- Evidências do candidato informadas pelo responsável incluem acesso, filtros, aviso de defasagem, continuidade do rate limiting com cache em arquivo e backup da configuração. O cotejo de 01 a 07/12 registrou 57 correspondências em centavos, 16 indisponibilidades preservadas e 11 registros não comparáveis. A publicação definitiva segue condicionada ao aceite.
- Verificações existentes incluem 66 testes e 949 asserções na última suíte completa registrada, mais 11 testes focados e 132 asserções na correção posterior de defasagem. O build posterior passou. O Pint geral tem quatro desvios preexistentes documentados na etapa 9.

| Ordem | Mensagem proposta | Arquivos |
|---|---|---|
| 1 | `feat(admin): integra rubricas reais e protege as rotas da DUB-003` | `app/`, `config/dubay.php`, `routes/admin.php`, `routes/console.php`, views administrativas e testes da entrega, incluindo apenas as três fixtures sintéticas em `tests/Fixtures/Dubay/`. |
| 2 | `docs(dubay): consolida evidências e procedimento de implantação` | Documentos modificados em `docs/`, `.gitignore` e o script existente `scripts/dubay-etapa-9-diagnostico.sh`. |

O índice estava vazio na revisão. A busca por padrões reconhecíveis de credenciais nos arquivos candidatos à entrega não encontrou ocorrências. As fixtures identificadas são sintéticas. Arquivos de ambiente, SQLite, backups, exportações reais e build local ficam fora dos commits. Revise a lista explícita de arquivos e o diff no índice quando houver autorização para preparar o primeiro commit.

## Pendências por responsável

| Responsável | Pendência para o corte |
|---|---|
| Supervisor | Aprovar a conta e o escopo administrativo, aceitar as evidências financeiras e operacionais, autorizar a release, a janela e a reversão. |
| Responsável pelo AppBarber e pela publicação | Regularizar as sessões de Santa Quitéria e Sobral seguindo o roteiro oficial. Conferir as rubricas com os relatórios oficiais do AppBarber em dois períodos fechados e registrar o tratamento dos 11 casos sem rastreabilidade comparável. Comprovar atualização automática das duas variantes e preservação da última publicação válida. |
| Operador da infraestrutura, após autorização | Comprovar o isolamento no contexto efetivo do FPM, validar a release candidata à publicação e executar o corte, a verificação externa e, se necessária, a reversão. [Runbook](dubay-003-implantacao.md#aceite-do-isolamento-e-corte-da-release) |

## Validação de contrato e fórmulas

| Grupo | Regra confirmada e limite |
|---|---|
| Cartão `I083–I085` | Totalizador diário por unidade. Bruto deve ser igual a líquido mais taxas, em centavos. O leitor revalida o fechamento quando as três rubricas monetárias pertencem à mesma coleta, unidade e data. Lacunas continuam visíveis. |
| Recebimentos `I088–I089` | Bruto e líquido do relatório diário. Sem vínculo transacional ou política de faturamento operacional validada. |
| Despesas `I090` | Totalizador diário da fonte. A equivalência com o KPI mensal `I017` exige validação de regime contábil, competência e cobertura. |
| Demais KPIs comerciais | Faturamento, ticket, atendimentos, comissões, composição, ranking, metas e comparações precisam de fonte aprovada e escopo válido. A documentação de produto descreve cálculos candidatos e escopos, e seus parâmetros de referência não alimentam os dados do painel. |
| Filtros e visão de todas as unidades | IDs vindos da publicação, dia de referência dentro da competência e interseção dos filtros. O conjunto das unidades é exibido em tabelas independentes, com a mesma competência. O contrato não autoriza um total financeiro consolidado. |
| Cobertura e atualização | Dias com valor publicado e dias com registro de fonte são contagens distintas. Zero conta como valor quando confirmado. A data de publicação, a hora da última tentativa e a última confirmação são preservadas separadamente. O estado desatualizado vem da publicação, e o diagnóstico mantém seu aviso de quatro horas para a última coleta com valor. |

## Evidência histórica disponível desde 01/12/2026

`VIABILIDADE_COLETA_RETROATIVA.md` registra 14 recortes consultados, com as duas unidades de 01 a 07/12/2026. Todos os lotes terminaram parciais. O dia 07/12 foi consultado durante a operação e seus valores precisam de confirmação de fechamento.

| Fonte | Santa Quitéria | Sobral |
|---|---|---|
| Cartão `I083–I085` | 5 dias com linha válida, 2 vazios | 5 válidos, 2 vazios |
| Recebimentos `I088–I089` | 7 dias com linha válida | 5 válidos, 2 vazios |
| Despesas `I090` | 5 dias com linha válida, 2 vazios | 3 válidos, 4 vazios |

A evidência também registra agenda com lacuna no catálogo de profissionais nas duas unidades, cancelamentos sem estrutura validada e histórico de itens indisponível. Atendimento, comissões, itens vendidos, planos e métricas individuais continuam sem série confirmada no recorte. `COBERTURA_HISTORICA.md` documenta amostras pontuais anteriores de agenda, úteis como evidência de retorno, sem caracterizar uma série retroativa. `RECONCILIACAO_FINANCEIRA.md` documenta dois recortes positivos de novembro, com os totais das seis rubricas conferidos. Esses recortes ficam fora da janela de dezembro requerida para esta investigação.

O pacote autorizado não inclui `COBERTURA_HISTORICA_DEZEMBRO_2026.csv`, `MATRIZ_INDICADORES.csv`, as evidências diárias citadas ou uma publicação real autorizada para conferência. Os dias exatos das lacunas em 01–07/12 e a cobertura desde 08/12 permanecem **sem evidência no material entregue**. Resposta vazia, indisponibilidade e zero confirmado devem continuar distintos. Nenhuma coleta foi disparada.

## Roteiro de testes manuais

| Passo | Resultado esperado |
|---|---|
| 1. Conferir publicação e autorização | Registrar a versão da aplicação, identificador da publicação, período, fuso, responsável e ambientes. Validar o arquivo completo com `php artisan dubay:validate-export` no contexto aprovado e verificar acesso administrativo definido para ambas as rotas. |
| 2. Exercitar filtros e interface | Conferir a competência inicial, trocar de competência e unidade, limpar filtros e testar seleção inválida. A navegação fica na aba escolhida ao aplicar filtros. Conferir leitores de tela, teclado e tabela financeira rolável em tela estreita. |
| 3. Conferir valores nas duas unidades | Selecionar dois períodos fechados com as fontes autorizadas. Para cada rubrica verificável, comparar unidade, data de referência, valor em centavos, data de coleta e estado. Em cartão, conferir bruto, líquido e taxas da mesma coleta. Registrar divergências e lacunas por unidade, data e rubrica em canal privado. |
| 4. Conferir recortes e cobertura | Em **Todas as unidades**, comparar cada tabela com a respectiva seleção individual. Conferir o número de dias com valor de cada rubrica e dias com registro de fonte. Confirmar que zero aparece como valor, ausência não gera número e lacunas mantêm os estados publicados. |
| 5. Conferir atualização e diagnóstico | Verificar publicação em horário diferente da última tentativa e da última confirmação. Conferir dias parciais, valores preservados e o aviso de quatro horas no diagnóstico. Em ambiente isolado, testar publicação ausente ou inválida e o monitor opcional sem usar arquivos do serviço real. |
| 6. Conferir acesso e implantação | Verificar HTTP redirecionado para HTTPS, certificado, `/up`, 401 sem credencial ou com credencial inválida, 403 para conta sem autorização e 200 com `private, no-store` para a conta aprovada. Conferir o limite em ambiente autorizado para esse teste. Confirmar homologação e demais serviços antes e depois do corte. |
| 7. Ensaiar reversão | Em ambiente autorizado, comprovar os passos para desabilitar o acesso ou recuperar a release e a publicação aprovadas. Registrar responsáveis, tempos e resultados. |

Registre cada passo como aprovado, falhou ou pendente, com data, responsável, ambiente e evidência acessível ao público autorizado. O roteiro manual operacional depende da disponibilização da fonte real e da aprovação de acesso. Os testes automatizados usam somente fixtures sintéticas e SQLite em memória.

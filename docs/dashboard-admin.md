# DUB-001 — Dashboard administrativo

O dashboard da branch `feature/dashboard-admin` reúne os indicadores consolidados, a evolução do faturamento, o comparativo entre unidades, a composição das receitas, o ranking de profissionais e o cumprimento das metas. A implementação atual usa o mock oficial em ambiente local.

## Requisitos e dependências

- PHP `^8.2` conforme o `composer.json`, com execução local validada em PHP 8.3. Laravel 12 e Composer para as dependências PHP.
- Node.js e npm para o frontend. O ambiente local usa Node.js 22 e Vite 6. O projeto inclui Blade, Tailwind CSS 4, Alpine.js e Chart.js. O bundle administrativo carrega Chart.js para os três gráficos.
- Dependências do projeto disponíveis em `vendor/` e `node_modules/`. A suíte usa PHPUnit 11 e a verificação de estilo usa Laravel Pint.
- Pacote oficial **Dubay Mock API v1** extraído em `storage/app/dubay_mock_api/`, com permissão de leitura para o processo PHP.

## Configuração do mock e do ambiente

O pacote do mock é local e ignorado pelo Git. A raiz é definida no registro do provedor em [AppServiceProvider.php](../app/Providers/AppServiceProvider.php). Coloque `openapi.yaml`, `data/` e `schemas/` diretamente em `storage/app/dubay_mock_api/`. O `openapi.yaml` oficial usa sintaxe JSON compatível com YAML. O diretório `docs/` do pacote contém a documentação de referência, incluindo `LARAVEL.md`, `DADOS_E_INDICADORES.md`, `CENARIOS.md` e `indicator_source.json`.

| Variável | Uso local |
|---|---|
| `APP_ENV` | Use `local` para registrar a rota administrativa e habilitar consultas ao mock. |
| `APP_KEY` | Chave válida da aplicação Laravel. Em uma cópia local nova cujo `.env` ainda tem a chave vazia, gere-a com `php artisan key:generate`. |
| `DUBAY_DATA_DRIVER` | Opcional. O padrão e único driver registrado é `mock`, conforme [config/dubay.php](../config/dubay.php). |
| `SESSION_DRIVER` | O painel passa pelo middleware web do Laravel. A execução abaixo usa `file` para manter a sessão local em arquivo. |
| `CACHE_STORE` | A execução abaixo usa `array` para o cache Laravel em memória. |

O mock lê arquivos no disco. A execução abaixo dispensa um banco de dados para as consultas do painel e para a sessão. Use o `.env` local da aplicação como base, conforme o [.env.example](../.env.example).

## Execução local

A partir da raiz do projeto, com as dependências PHP e Node já instaladas, inicie o Laravel em um terminal.

```bash
APP_ENV=local SESSION_DRIVER=file CACHE_STORE=array php artisan serve --host=127.0.0.1 --port=8000
```

Em outro terminal, inicie o Vite em modo de desenvolvimento.

```bash
npm run dev
```

Para servir os assets compilados, use `npm run build` com o servidor de desenvolvimento do Vite encerrado. O Laravel usa o manifesto em `public/build/` quando o modo de desenvolvimento do Vite está inativo.

Abra [http://127.0.0.1:8000/admin/dashboard](http://127.0.0.1:8000/admin/dashboard). A rota `GET /admin/dashboard` se chama `admin.dashboard` e consta em [routes/web.php](../routes/web.php). O HTML é renderizado pelo Laravel. O seletor usa o parâmetro de consulta `month` no formato `AAAA-MM`. A seleção padrão é a competência mais recente retornada para o grupo. Um parâmetro inválido retorna HTTP 422 quando a consulta de competências é bem-sucedida.

## Arquitetura do provedor de dados

O contêiner Laravel injeta `DubayDataProvider` no `DashboardController`. A interface `fetch(string $operationId, array $filters = []): DubayResult` retorna o status HTTP e o payload com as chaves `data`, `meta` e `errors`. O registro usa escopo por requisição. O provedor reutiliza o mapa, os modelos e as fixtures já carregados durante a requisição. [Serviços DubayApi](../app/Services/DubayApi/)

`JsonMockDataProvider` resolve cada `operationId` via OpenAPI, localiza a fixture pelo `x-data-file` e confere se o caminho real pertence ao diretório esperado. Decodifica os JSONs com `JSON_THROW_ON_ERROR`. `MockSchema` verifica os filtros declarados, os envelopes do pacote v1 e o formato de cada valor de indicador segundo o catálogo. Os filtros usam igualdade exata para IDs, competência e estados, e limites inclusivos para datas.

Uma consulta válida sem registros retorna HTTP 200 com `data` vazio. Operações ou filtros inválidos retornam HTTP 400. Arquivos ausentes, ilegíveis ou incompatíveis retornam HTTP 503. O cenário oficial `get_query_error` também retorna HTTP 503. O painel apresenta os dados das consultas que tiveram sucesso quando outra consulta falha.

`DashboardController` organiza a competência, os cards e os insights. `DashboardAnalytics` prepara séries, composição, ranking e metas. As views Blade renderizam os resultados e serializam os dados usados pelo [bundle administrativo do Chart.js](../resources/js/admin/dashboard.js). [Controller](../app/Http/Controllers/Admin/DashboardController.php) · [Preparação das análises](../app/Http/Controllers/Admin/DashboardAnalytics.php)

## Contratos e operações

Os caminhos da tabela são referências do OpenAPI. O mock resolve essas operações por leitura local. Os valores monetários trafegam em centavos inteiros e são exibidos em reais.

| Operação | Caminho no contrato | Filtros e finalidade no painel |
|---|---|---|
| `get_dashboard` | `/v1/dashboard` | `scope_id=mock-group` para as competências, a série consolidada e o resumo do grupo. Uma consulta com `month` obtém os resumos da competência para unidades e profissionais, identificados pelo `scope_id`. |
| `get_indicators` | `/v1/indicators` | `scope_id=mock-group` e `month` para os cinco cards e a participação oficial de cada receita. |
| `get_indicator_catalog` | `/v1/indicator-catalog` | Consultada internamente pelo provedor para validar `value` conforme o `value_schema` do indicador. |
| `get_insights` | `/v1/insights` | O controller seleciona `growth` e `decline` por `period.month` no envelope. O contrato desta operação oferece filtros de unidade e cliente. |
| `get_units` | `/v1/units` | Catálogo de unidades para identificar as linhas e séries do painel. |
| `get_professionals` | `/v1/professionals` | Catálogo de profissionais e vínculos com as unidades, usado no ranking. |

### Cards e análises

| Elemento | Campos e comportamento |
|---|---|
| Faturamento bruto total | `I007.value`, equivalente a `dashboard.gross_cents` no grupo. |
| Ticket médio por cliente | `I021.value`, equivalente a `dashboard.ticket_client_cents`. |
| Atendimentos concluídos | `I040.value`, equivalente a `dashboard.visits`. A métrica conta visitas realizadas. Agendamentos e clientes atendidos têm contagens próprias no contrato. |
| Despesas e comissões | `I017.value` e `I018.value`, equivalentes a `expenses_cents` e `commissions_cents`. O card exibe separadamente a validação da fonte AppBarber. |
| Crescimento e queda | `insights.value` para `growth` e `decline`, com barras divergentes, sinais, setas e estado neutro para zero. A disponibilidade depende de uma comparação oficial para o período. |
| Evolução do faturamento bruto | Linha em Chart.js com `gross_cents` do grupo, em ordem cronológica até a competência selecionada. Períodos sem valor permanecem sem ponto no gráfico. |
| Faturamento bruto por unidade | Barras com o `gross_cents` de cada unidade na mesma competência, seguindo o conceito de `I006`. |
| Composição das receitas | Rosca com as quatro categorias de `revenue_engines_cents`: `recorrencia`, `avulso`, `extra` e `produto`. A rosca depende de cobertura, total positivo e conciliação com o bruto. O percentual exibido vem de `I024.value.<categoria>.actual_percent` quando disponível. |
| Ranking de profissionais | Tabela decrescente por `gross_cents` no escopo profissional, seguindo o conceito de `I008`. Inclui posição, nome, unidade e faturamento. Empates compartilham posição. Profissionais com valor ausente ficam sem classificação. |
| Cumprimento das metas | `target_cents`, `gross_cents` e `target_attainment_percent` para grupo e unidades, seguindo os conceitos de `I032` e `I033`. O preenchimento visual para em 100%. O texto mantém o percentual oficial. |

Os estados de apresentação distinguem zero medido, valor ausente, cobertura parcial e estimativa. A disponibilidade contratual de cada observação e a validação da fonte AppBarber são informações distintas. Os gráficos têm alternativas textuais com os valores. [View principal](../resources/views/admin/dashboard.blade.php) · [View das análises](../resources/views/admin/dashboard-analytics.blade.php)

## Testes e build

Com o mock oficial presente, execute a suíte com SQLite e sessão em memória.

```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: CACHE_STORE=array SESSION_DRIVER=array php artisan test
npm run build
```

A cobertura específica está em [JsonMockDataProviderTest.php](../tests/Unit/JsonMockDataProviderTest.php), [AdminDashboardTest.php](../tests/Feature/AdminDashboardTest.php) e [DashboardAnalyticsTest.php](../tests/Feature/DashboardAnalyticsTest.php). Ela inclui leitura e filtragem das operações, seleção de competência, valores dos gráficos, ranking, metas, origem e cobertura, falhas do mock e restrição da rota a `local`.

## Limitações e publicação

- O histórico, as metas e as comparações dependem dos períodos e escopos presentes no mock oficial. Uma competência válida pode ter faturamento disponível e nenhuma comparação oficial de crescimento.
- A interface identifica a origem sintética e preserva as classificações do catálogo. Despesas, comissões e participações de receita podem estar disponíveis no mock com a fonte AppBarber classificada como `NÃO VALIDADO`.
- A rota e a leitura do mock estão restritas a `local`. A publicação exige a **autenticação administrativa oficial**, com autorização de acesso ao painel e aos escopos aplicáveis.
- A publicação também exige o **provedor HTTP oficial**. A implementação futura deverá usar o vínculo de `DubayDataProvider` no contêiner e preservar os identificadores de operação, filtros, envelopes, status e unidades do contrato. A configuração atual registra apenas o driver `mock`.

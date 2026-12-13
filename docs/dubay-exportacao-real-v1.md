# DUB-003 — Contrato das exportações reais v1

Contrato levantado por leitura de `exportar_operacao.py`, `test_exportar_operacao.py` e `INTEGRACAO_DADOS_REAIS.md` do pacote autorizado. O OpenAPI da DUB-001 orienta os nomes das operações, filtros e campos de resposta existentes. O mock usa IDs e origem próprios, enquanto a publicação real tem um contrato de entrada separado.

## Publicações

| Publicação | Campos |
|---|---|
| Completa, `indicadores-reais-v1.json` | `versao`, `origem`, `fuso`, `publicado_em`, `periodo`, `indicadores_diarios`, `unidades` e `cobertura`. |
| Reduzida, `financeiro-v1.json` | Os seis campos comuns. O exportador remove `unidades` e `cobertura` da projeção publicada para o diagnóstico. |

`versao` é o inteiro `1`, `origem` é `appbarber` e o fuso de referência é `America/Fortaleza`. `publicado_em` é um timestamp ISO 8601 com offset. `periodo.inicio` e `periodo.fim` são datas inclusivas `AAAA-MM-DD` em ordem cronológica, com até 366 dias conforme o limite do publicador. As listas, quando presentes, precisam ser arrays JSON. O leitor usa `unidades` e `cobertura` de forma independente quando disponíveis. O catálogo contém `id`, `name` e `timezone`. Com catálogo presente, todos os registros devem pertencer a unidades publicadas. Sem catálogo, o leitor conserva os IDs presentes nos registros.

## Indicadores diários

Cada registro contém `unidade`, `data_referencia`, `indicador`, `fonte`, `valor_centavos`, `estado`, `coletado_em`, `ultima_tentativa_em`, `granularidade` e `origem`. A chave de uma observação é unidade, data e indicador. Duplicatas e datas fora do período invalidam a publicação para este consumidor. `granularidade` é `dia` e a origem é `appbarber`. Valores monetários são inteiros em centavos ou nulos, com zero preservado como valor confirmado.

| Rubricas | Fonte publicada |
|---|---|
| `I083` bruto de cartão, `I084` líquido de cartão e `I085` taxas de cartão | `totais_cartao` |
| `I088` bruto de recebimentos e `I089` líquido de recebimentos | `total_recebimentos` |
| `I090` despesas do totalizador diário | `total_despesas` |

O exportador exige um totalizador com estrutura validada, valores integralmente representáveis em centavos e, para cartão, bruto igual à soma de líquido e taxas. O leitor confere a igualdade quando as três rubricas monetárias vêm da mesma coleta, unidade e dia. Ele preserva lacunas e estados publicados.

| Estado publicado | Significado e resposta |
|---|---|
| `real` | Valor confirmado, com coleta válida igual à última tentativa em dia distinto da referência. Retorna `available`. |
| `real_parcial` | Valor confirmado com coleta da própria data de referência. Retorna `partial`. |
| `desatualizado` | Valor confirmado anterior preservado após tentativa sem confirmação. Retorna `available` para indicar a existência do valor, com `source_state` e `reason` iguais a `desatualizado`. O dashboard exibe esse estado junto do valor. |
| `indisponivel` | Valor e coleta válida nulos. A última tentativa pode estar presente. Retorna `unavailable`. |

`last_valid_collection_at`, `last_attempt_at` e `meta.published_at` representam, respectivamente, a coleta que confirmou o valor, a observação da tentativa mais recente e a publicação. O adaptador preserva as três informações e conserva o estado publicado sem aplicar um novo prazo de atualização. O v1 do exportador não define estado estimado.

## Cobertura

Cada linha de `cobertura` contém `unidade`, `data_referencia`, `fonte` e `estado`. O estado pertence à fonte e pode ser nulo em registros legados. Os campos `quantidade`, `coletado_em`, `duracao_fonte_s`, `duracao_lote_s` e `observacao` variam por tipo de fonte e podem estar ausentes ou nulos. Quando preenchidos, são respectivamente inteiro, timestamp, números em segundos e texto. O resultado de indicadores usa `meta.source_coverage` para preservar essas linhas no recorte de unidade e mês. Ausência desse campo distingue uma publicação sem informação de cobertura de uma lista vazia para o recorte. O adaptador não infere cobertura completa nem transforma contagem de fonte em valor de indicador.

## Uso no Laravel

O contêiner seleciona o provedor com `DUBAY_DATA_DRIVER=real`. `DUBAY_REAL_EXPORT_PATH` recebe o caminho absoluto de uma publicação sanitizada disponibilizada em área autorizada de leitura. A configuração vem sem caminho padrão e o serviço atual conserva sua configuração. Use uma área privada ignorada pelo Git para publicações autorizadas no workspace. As fixtures em `tests/Fixtures/Dubay` são sintéticas. Elas reproduzem `origem=appbarber` para testar o contrato de entrada e são usadas exclusivamente pelos testes.

- `get_units` aceita a publicação com catálogo e retorna as unidades publicadas. Na reduzida, retorna 503 por indisponibilidade do catálogo.
- `get_indicators` aceita `unit_id`, `scope_id` de unidade, `month`, `indicator_id` e `status` combinados por interseção. O mês seleciona observações diárias. `period.from` e `period.to` na observação preservam a data de referência. Uma consulta válida sem correspondência retorna 200 com `data: []`.
- `get_dashboard`, `get_insights`, `get_professionals` e `get_indicator_catalog` retornam 503 porque a projeção não contém seus dados. Filtros incompatíveis e operações desconhecidas retornam 400. Publicação ausente, ilegível ou inválida retorna 503, sem fallback para o mock.
- A leitura fica estável durante a vida do provedor, registrado por requisição. O publicador controla a troca atômica e a retenção aplicável. O Laravel não escreve publicações nem mantém cópia persistente.
- O comando `php artisan dubay:validate-export` usa a configuração do driver real para verificar a presença da estrutura da publicação completa. A saída informa o resultado sem exibir valores ou caminhos. [Implantação e reversão](dubay-003-implantacao.md)

## Apresentação no dashboard

No modo real, a aba **Rubricas financeiras** abre por padrão. O filtro de competência usa o período publicado e permanece disponível quando uma unidade fica sem registros naquele mês. A opção **Todas as unidades** mostra uma tabela diária por unidade. Na publicação reduzida, o seletor usa os IDs observados nas rubricas. Os KPIs comerciais continuam em suas seções com estado de indisponibilidade.

As tabelas distinguem valor confirmado, parcial, desatualizado, indisponível e dia sem registro. A cobertura por rubrica conta os dias com valor publicado, incluindo valores preservados, sobre os dias da publicação na competência. A cobertura por fonte conta dias com um registro de coleta e fica indisponível se a publicação omitir a cobertura. O resumo exibe a última coleta válida e a última tentativa dentre as rubricas do recorte. O horário de publicação é mostrado separadamente. A visualização não soma unidades ou rubricas.

## Pendências para publicação

Validar a entrega controlada da publicação completa ao serviço web, os IDs e escopos permitidos pela política administrativa, a cobertura desde 01/12/2026 e a conciliação em dois períodos fechados. A publicação reduzida não inclui regras de consolidação, dados profissionais ou métricas mensais. A correspondência entre despesas diárias e despesas mensais, assim como as fontes dos demais KPIs comerciais, permanece pendente. `operacao-v1.json` continua no fluxo do diagnóstico e seu contrato não está definido neste exportador. A ativação do driver no serviço depende de autorização própria.

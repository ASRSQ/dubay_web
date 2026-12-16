# Visão estratégica da Dubay

## Estrutura existente

O painel administrativo usa Laravel 12, Blade, Chart.js e o middleware `AuthorizeDashboard`.
As migrations existentes criam usuários, cache e fila. Os indicadores reais vêm de arquivos JSON sanitizados e publicados pelo scraper. `JsonRealDataProvider` serve as rubricas financeiras e `DashboardProfessionalRankings` prepara os rankings profissionais para a interface. O painel lê os snapshots locais mesmo com o AppBarber indisponível. A integração segue usando o banco da aplicação para autenticação.

A branch reaproveita o layout escuro da Dubay e a organização de filtros, cards e comparativos inspirada em FAROL1. O dashboard original de demonstração e a visão financeira por competência continuam disponíveis nos seus respectivos ambientes e abas. Nenhuma migration foi adicionada.

## Indicadores e cobertura

| Indicador | Classificação | Origem, cálculo e período |
|---|---|---|
| Clientes atendidos por colaborador | Disponível e validado para o recorte publicado | Ranking `clientes_atendidos` do AppBarber, QTD por profissional. Preserva a contagem retornada para cada intervalo. |
| Ticket médio individual | Disponível e validado como valor do relatório | Ranking `ticket_medio`, campo TicketMedio em centavos. A definição do ticket consolidado depende de faturamento e clientes únicos no mesmo escopo. |
| Serviços por cliente | Disponível, pendente de conferência de semântica | Quantidade de serviços do profissional dividida por clientes atendidos do mesmo profissional, unidade e período. Cliente zero ou medida ausente produz indisponibilidade. |
| Serviços e produtos por profissional | Disponível e validado como medida do relatório | Rankings de quantidade e valor por profissional. Os cards consolidados somam as linhas atribuídas do recorte. Valores de itens de serviço e produto são exibidos com as rubricas do ranking. |
| Tipos de serviço | Parcialmente disponível | Combinação dos rankings de quantidade e valor por unidade, profissional e descrição do serviço. As duas consultas podem devolver listas diferentes. Um volume ausente em uma lista permanece indisponível, mesmo que o serviço apareça na outra. |
| Recebimentos, cartões e despesas | Parcialmente disponível | Rubricas publicadas pelo coletor financeiro em centavos, por unidade e dia. Permanecem na análise financeira e no detalhe de Configuração. |
| Faturamento total e individual | Indisponível | A conciliação dos valores globais, recebimentos e comandas ainda precisa ser validada. |
| Clientes únicos consolidados e ticket médio geral | Indisponível | Precisam de deduplicação no escopo e conciliação com o faturamento. O painel apresenta as medidas individuais quando disponíveis. |
| Ativação, receita avulsa, extras e composição do ticket | Indisponível | Faltam classificação validada e denominador comum por escopo. O rótulo comercial utilizado no painel é Ativação. |
| Meta, saldo para a meta e ticket alvo | Indisponível no recorte real | O checkout analisado não tem metas reais vinculadas ao snapshot. Nenhuma meta fictícia é aplicada. |
| Lucro, margem, custo por cliente | Indisponível | Dependem da validação de custos e receitas. |
| Evolução mensal | Aguardando meses completos | Mostra recortes de mês civil publicados. A média usa apenas valores presentes de períodos elegíveis e preserva zeros confirmados. O lote de 1 a 15 de dezembro de 2026 é parcial. |

## Calendário e operação

Configure `DUBAY_RANKINGS_EXPORT_PATH` para o caminho privado do snapshot de rankings v1. Na VPS, a exportação atual fica em `/home/dubay_diagnostico_export/rankings-v1.json`. O usuário do Laravel precisa de leitura somente nessa exportação e nas exportações financeiras autorizadas.

Selecione início e fim para consultar exatamente um intervalo. Uma data inicial com final em branco consulta um dia. O painel nunca rateia clientes ou tickets de um intervalo maior para preencher um recorte menor. A coleta diária precisa publicar seus próprios recortes para aparecer no calendário. As consultas combinam unidade e ID do profissional, inclusive se duas unidades tiverem o mesmo identificador.

Amostra de validação real, disponível nas duas unidades de 1 a 15 de dezembro de 2026. A seleção de dia sem snapshot mostra indisponibilidade. O horário de atualização vem da coleta do recorte. Os snapshots, os dados pessoais e as credenciais ficam fora do Git.

## Validação

Foram adicionados testes para dia exato, recorte ausente, intervalo invertido, isolamento por unidade, zero, razão de serviços por cliente e correspondência de quantidade e valor por serviço. Execute a suíte com o mock oficial instalado em `storage/app/dubay_mock_api` para os testes legados. O ambiente real não depende desse material.

As capturas de tela foram produzidas numa prévia isolada, com os identificadores profissionais ocultados nas imagens. Nenhum deploy foi executado a partir desta branch.

# Gráficos diários e planejamento de metas

## Escopo

A aba **Profissionais** agora apresenta, em sequência e largura total, a evolução financeira e a evolução do ticket médio. Unidade, profissional, intervalo consultado, mês da meta, categoria e modo diário/acumulado são preservados na consulta.

O financeiro distingue o intervalo consultado do mês de referência da meta. O seletor oferece Total, Recorrência, Serviços extras, Produtos e Serviços avulsos. Metas financeiras ficam separadas das metas de participação percentual dos quatro pilares.

## Fontes e limitações verificadas

O export `indicadores-reais-v1.json` fornece o indicador `I088` (recebimentos brutos) por unidade e dia. Ele não identifica profissional nem classifica os recebimentos nos quatro pilares. A tela usa essa série somente no escopo da unidade; na visão consolidada, soma as unidades apenas quando todas têm valor para o dia.

O export de rankings traz ticket médio, clientes e composição por profissional, mas somente como totais do intervalo. Não há uma contagem diária de clientes únicos nem receita diária por barbeiro. Portanto:

- Quando não há observações financeiras diárias no recorte, o gráfico pode distribuir o total agregado disponível igualmente pelos dias úteis transcorridos, apenas para mostrar uma média diária estimada. As barras e os tooltips identificam esse rateio; ele não representa valores reais registrados em cada data.
- Para Total, o montante de referência é estimado por clientes atendidos × ticket médio. Para um pilar, só se usa o total do ranking quando a composição estiver completa no recorte e escopo selecionados.
- Não se atribuem recebimentos da unidade a barbeiros.
- Não se calcula ticket médio diário sem clientes únicos por dia.
- No filtro de profissional, eventual estimativa vem somente dos totais daquele profissional; no filtro de pilar, vem somente da composição daquele pilar. A série I088 da unidade nunca é usada como substituta nesses escopos.
- Dias indisponíveis e sem coleta permanecem como lacunas. Uma lacuna antes do último valor impede apresentar acumulado, saldo restante e esforço diário como se fossem completos.
- I088 é apresentado como recebimento bruto, não como faturamento conciliado.

O arquivo do scraper observado nesta implementação cobre 01 a 15/12/2026 e contém lacunas/valores parciais. O indicador `I088` não alimenta, por si só, a composição comercial dos pilares.

## Cálculos

- Receita total estimada, apenas quando não existe uma meta monetária: clientes-alvo × ticket médio-alvo. A interface identifica esta meta como estimada.
- Meta financeira explícita: valor cadastrado para receita total ou para um pilar, armazenado em `AdminGoal.target_value` como reais.
- Participação percentual: continua armazenada nas métricas `*_participacao`, sem conversão automática em meta monetária.
- Meta acumulada planejada: meta financeira × dias de trabalho transcorridos ÷ dias de trabalho previstos no mês.
- Barras estimadas: total do recorte ÷ dias de trabalho transcorridos, com distribuição de centavos para preservar exatamente o total. Essa projeção uniforme nunca é rotulada como coleta diária real.
- Saldo restante: máximo entre zero e meta menos o valor diário observado completo ou, quando não há dados diários, o total estimado agregado.
- Receita diária necessária: saldo restante ÷ dias de trabalho a partir da data atual, incluindo hoje se estiver configurado como dia de trabalho.
- Ticket médio por período: ranking agregado informado pelo AppBarber. A linha diária e a linha acumulada ficam indisponíveis até recebermos receita diária e clientes únicos diários.
- Contribuição de categoria ao ticket geral: no filtro individual, valor agregado da categoria ÷ clientes atendidos daquele profissional; não representa ticket exclusivo dos compradores da categoria. A visão de unidade não publica essa contribuição porque a fonte não permite deduplicar clientes entre profissionais.

Dias padrão: segunda a sábado. Para profissional, o cálculo usa a escala mensal configurada em **Configuração**. Na visão da unidade/empresa, usa a união dos dias configurados para a equipe correspondente. Datas passadas não entram no denominador; saldo zero identifica meta alcançada; sem dias restantes, o ritmo não divide por zero.

## Interface e interação

- Os gráficos são empilhados, com 360 px de altura em desktop e celular.
- A série financeira usa barras azuis nas visões diária e acumulada; a meta planejada permanece como linha azul acinzentada tracejada. O esforço necessário é exibido em barras douradas: valor por dia útil restante ou acumulado necessário até o fim do mês.
- A visão diária apresenta recebimentos observados quando disponíveis e, na ausência deles, a média estimada pelos dias úteis transcorridos.
- A data atual marca o início da área futura em dourado suave.
- Legendas permitem ligar/desligar séries; tooltips mostram data, categoria, estado da coleta, valor diário e acumulado quando disponíveis.
- O gráfico de ticket mostra a meta horizontal quando cadastrada. Sem série diária, exibe uma mensagem de ausência de fonte em vez de uma escala fictícia.

## Verificação

Testes unitários da série cobrem lacunas, isolamento entre unidade/profissional/pilar e contagem de dias de trabalho. O Playwright validou Santa Quitéria, Sobral, consolidado, profissional, as cinco categorias, os modos diário/acumulado, desktop (1440 px) e celular (390 px), sem erros de console ou requisições falhadas.

As imagens em `docs/evidencias/` foram capturadas em ambiente local temporário usando dados sintéticos, sem valores reais ou dados de clientes.

## Pendência para habilitar planejamento diário completo

Publicar, de forma sanitizada, uma observação diária de receita classificada por unidade e profissional, incluindo identificador estável do cliente para contagem de únicos no intervalo, estado/cobertura e data de coleta. A fonte também deverá identificar os pilares sem duplicar recebimentos e comandas. Até essa fonte existir, as lacunas acima são deliberadas.

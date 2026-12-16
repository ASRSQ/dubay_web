# Iteração visual Dubay

## Referências

O arquivo obrigatório foi localizado em `/home/dubay_scrap/references/modelo.svg`. Ele define o canvas 1000 x 625, sidebar azul de 170 px, fundo #F5F5F2 e o agrupamento executivo em três faixas. A prévia anterior tinha navegação superior, excesso de rolagem, valor indisponível em grande escala e KPIs sem grade.

O HTML institucional e os arquivos CSS/Tailwind do site não estavam presentes neste ambiente. Foram aplicadas as cores e referências fornecidas pelo solicitante, com azul #082754 e dourado institucional.

## Alterações

- Sidebar compacta de 210 px no desktop e menu superior adaptado em telas menores.
- Cabeçalho compacto em fundo branco com filtros acessíveis.
- Hero financeiro dimensionado para estado indisponível discreto.
- Cards de indicadores em grade responsiva.
- Tabelas com cabeçalhos, linhas alternadas, rolagem e primeira coluna fixa.
- Cores consistentes com o protótipo.
- Modo reunião recolhe menu, filtros e navegação administrativa.
- Sem valores financeiros ou metas inventadas.

## Dados

Os rankings reais fornecem clientes atendidos, ticket médio individual, volume e valor de serviços e produtos, além de tipos de serviço por profissional. A conciliação de faturamento, composição recorrente, metas financeiras, extras, ocupação e recorrência completa permanecem indisponíveis. O protótipo mostra as áreas que os dados atuais sustentam e mantém explícitas essas ausências.

## Evidências e validação

Capturas da iteração local em `/home/dubay_redesign_evidencias/iteracao3-1440.png` e `iteracao3-390.png`. Resoluções 1920x1080, 1440x900, 1366x768 e 390x844 renderizaram. O modo reunião foi acionado no navegador. Os filtros por unidade, colaborador e intervalo permanecem no cabeçalho.

Build Vite executado. PHPUnit e validação de combinações de filtros executados anteriormente na mesma branch. A revisão atual encontrou um overflow horizontal residual em 390 px causado por tabela de sete colunas, contido na região com rolagem horizontal. O fluxo funcional preserva essa rolagem para leitura das colunas.

## Limites pendentes

O protótipo SVG contém quatro motores de receita, gráfico de rosca e composição ideal. Não é correto preencher esses gráficos com o snapshot atual porque a coleta publicada não classifica faturamento real em quatro categorias conciliadas. Metas configuráveis, recorrência, exportação PNG com formatos sociais e navegação de cada seção por teclado também permanecem pendentes nesta iteração.

O deploy de produção não foi feito nesta rodada. A revisão usa dados do snapshot real numa instância local isolada.

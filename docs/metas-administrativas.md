# Metas administrativas

## Escopo

As metas ficam na tabela `admin_goals`, sem alterar snapshots do AppBarber. Cada meta pertence à empresa inteira (`todas`), a uma unidade ou a um profissional identificado dentro da unidade, a um mês (`AAAA-MM`) e a um indicador. Salvar novamente a mesma combinação atualiza o valor existente. As rotas de gravação e remoção usam a mesma autorização administrativa do painel, com HTTPS em produção e proteção CSRF.

## Indicadores configuráveis

- Clientes atendidos.
- Ticket médio.
- Serviços realizados e serviços por cliente.
- Ativações realizadas.
- Participação percentual de recorrência, serviços extras, produtos e serviços avulsos.

Não há meta de faturamento nesta etapa. Valores de contagem aceitam somente inteiros. Metas de composição aceitam de 0% a 100% e, juntas, não podem ultrapassar 100% para o mesmo escopo e mês. A interface mostra o realizado percentual e a meta percentual explicitamente.

## Comparação com dados

O painel compara uma meta apenas quando escopo e mês coincidem com os filtros selecionados. Clientes, serviços, ativações, ticket médio e composição são calculados a partir dos dados publicados. O ticket médio consolidado usa ponderação pela quantidade informada por profissional; não é deduplicação de pessoas. Sem dados suficientes, o realizado e o atingimento ficam indicados como indisponíveis, nunca como zero.

O valor realizado de faturamento permanece indisponível até existir conciliação de recebimentos e comandas. A meta pode ser cadastrada desde já, mas a tela não inventa um realizado para calcular atingimento.

## Operação

Na aba **Metas**, selecione mês, empresa/unidade e, opcionalmente, um profissional daquela unidade. Cadastre cada indicador e seu valor. A mesma combinação pode ser atualizada na lista; também é possível removê-la. A Visão geral usa metas percentuais do escopo atual para comparar cada motor. Metas de empresa não são copiadas automaticamente para unidades ou profissionais.

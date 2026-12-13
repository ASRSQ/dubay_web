# DUB-003 — Etapa 9 · Integração obrigatória com dados reais

## Evidência do ambiente candidato

Após a atualização do candidato na porta 8087, o responsável informou HTTP 401 no acesso anônimo, HTTP 200 no dashboard autenticado e HTTP 200 no diagnóstico financeiro autenticado. A homologação original e o HTTPS também retornaram HTTP 200.

Os filtros autenticados de Santa Quitéria e Sobral passaram no candidato. Ambas as unidades exibiram as seis rubricas de 01 a 07/12/2026, os estados de disponibilidade e o aviso de fonte desatualizada. Com cache `array`, o saldo ficou em 59 nas duas requisições. Após a troca para `CACHE_STORE=file` e o backup da configuração, o responsável confirmou duas respostas anônimas 401, limite 60 e saldo de 59 para 58. A continuidade entre requisições está comprovada no candidato. O cotejo independente de valores com as auditorias restantes continua no item 7.

Resultados fornecidos pelo responsável nesta retomada. O código e os testes do workspace foram verificados separadamente.

| Verificação | Evidência do candidato |
|---|---|
| Provedor e escopo | `JsonRealDataProvider` ativo. Santa Quitéria e Sobral, de 01 a 07/12/2026. |
| Integridade | 84 registros, sendo 57 reais, 11 reais parciais e 16 indisponíveis. Nenhuma duplicidade ou inconsistência entre estados e valores. |
| Cartão | 11 conciliações aprovadas, 3 incompletas e nenhuma divergência matemática. As três incompletas permanecem sem fechamento comprovado. |
| Paridade | Correspondência integral entre as publicações completa e reduzida na amostra conferida. |
| Auditoria de 01 e 02/12 | 23 valores correspondentes e uma indisponibilidade preservada. Este resultado cobre o recorte comparado. |
| Aplicação | Testes do provedor com dados reais aprovados. Seis cenários de teste direto de controller e HTML aprovados. Isso comprova o fluxo direto e deixa em aberto o acesso HTTP autenticado à instância candidata. |
| Operação | Segundo o relato operacional, a coleta financeira e a revisão falham desde 08/12/2026. Santa Quitéria e Sobral estão em “coleta pausada até revisão da sessão”. A retomada e a periodicidade das próximas publicações ainda precisam de comprovação. |

A tentativa local de acessar `127.0.0.1:8087/up` terminou sem conexão. Esse resultado descreve a conectividade do workspace atual. A situação do serviço no host do candidato continua pendente de verificação pelo operador.

## Subdomínio confirmado e verificação pública

Em 13/12/2026, o supervisor Alex confirmou `https://dubay-web.spacesolutionsce.com/` como destino, com IPv4 esperado `173.249.27.52`. A consulta inicial ficou bloqueada pelo sandbox. A consulta posterior, com aprovação limitada à rede pública e sem credenciais, confirmou o registro A no IPv4 esperado e uma resposta DNS sem registros AAAA. HTTP respondeu **200**, por DNS e IP direto, sem redirecionamento. HTTPS falhou na validação do nome nas duas tentativas. O OpenSSL confirmou que o certificado apresentado era de `racha.spacesolutionsce.com`. A renovação e a validade de um certificado para o hostname correto seguem pendentes.

## Revisão financeira e lacunas históricas

- **01–02/12** tiveram 23 valores correspondentes e uma indisponibilidade preservada, em 24 registros. **03–07/12** tiveram 34 valores correspondentes, 15 indisponibilidades preservadas e 11 registros não comparáveis, em 60 registros. O consolidado informado é de **57 correspondências, 16 indisponibilidades preservadas e 11 não comparáveis em 84 registros**.
- As correspondências comprovam igualdade de valores em centavos por unidade, dia e rubrica. O horário da auditoria original pode estar ausente, pois a exportação obtém esse horário do diário de execuções ou de uma coleta posterior. Sem evidência temporal comum, a coincidência não comprova a mesma coleta e uma diferença não constitui divergência confirmada. O cotejo independente com os relatórios oficiais do AppBarber em dois períodos fechados continua obrigatório para o aceite.
- Na evidência documental original de 01–07/12, ambas as unidades tiveram cinco dias com linha válida de cartão. Recebimentos tiveram sete em Santa Quitéria e cinco em Sobral. Despesas tiveram cinco em Santa Quitéria e três em Sobral. Todos os lotes terminaram parciais e 07/12 foi consultado durante a operação. O responsável identificou três divergências entre o CSV histórico e a exportação e as atribuiu a coletas posteriores em 07/12. Esses números descrevem momentos diferentes da coleta.
- **Desde 08/12**, o candidato informado não tem período publicado. O CSV diário e as evidências detalhadas citadas pelos contratos continuam fora do material disponível no workspace. A janela exata dos vazios e o fechamento dos dois períodos previstos para aceite ficam pendentes. Ausência, parcialidade e zero medido continuam distintos.
- Os catálogos históricos relatados contêm nove profissionais em Santa Quitéria e cinco em Sobral. A composição atual e a continuidade histórica desses vínculos não foram confirmadas. Faturamento, visita realizada, comissões, ranking e despesas mensais continuam sem fonte validada para esta entrega. Recebimentos, cartões e despesas diárias permanecem rubricas distintas. O painel mantém os filtros por competência e unidade e mostra todas as unidades em tabelas independentes.

## Atualização e diagnóstico operacional

O exportador autorizado foi revisado somente por leitura. Ele monta a publicação completa, e a opção de publicação para o Laravel gera a projeção reduzida com troca atômica. O Laravel lê a publicação configurada e conserva uma versão estável por requisição. Um teste isolado com arquivos sintéticos verifica que a requisição seguinte relê a substituição e que um arquivo inválido retorna 503. O teste comprova o comportamento do consumidor. A cadência do publicador e a entrega automática de ambas as variantes ainda exigem evidência operacional.

No dashboard, a publicação, a última tentativa e a última confirmação são exibidas separadamente. A célula identifica unidade, data e rubrica e mostra a coleta válida quando presente. A última tentativa aparece na célula quando difere da coleta válida ou quando a rubrica não tem confirmação. Um arquivo republicado pode manter a mesma última coleta válida. Um dia histórico confirmado pode permanecer válido mesmo durante uma falha atual.

A publicação conferida cobre até 07/12. O dashboard sinaliza a defasagem da fonte com a última coleta válida das unidades selecionadas em toda a publicação, usando o prazo de quatro horas já aplicado no diagnóstico. A data exibida vem da coleta válida, e os estados das rubricas históricas são preservados. A verificação visual no candidato continua pendente.

A documentação disponível confirma que a sessão de cada unidade requer verificação manual e que a identidade da unidade foi conferida pelo mecanismo existente no piloto. O roteiro oficial detalhado para regularizar as sessões do AppBarber não foi localizado nos materiais autorizados. O operador responsável deve obter esse roteiro e validar separadamente as sessões de Santa Quitéria e Sobral, mantendo a pausa e os bloqueios de segurança até a revisão.

Para a triagem, registre primeiro os horários dos timers, o resultado e o código de saída dos serviços. Depois, compare passivamente os metadados das duas publicações antes e depois de **uma janela já programada**. Se o timer disparou e o serviço falhou, o operador deve apurar a causa no canal privado autorizado e registrar apenas a categoria e o horário, sem copiar mensagens com cabeçalhos, caminhos privados ou credenciais. Se o serviço terminou com sucesso e a entrega ficou igual, verifique com o publicador qual variante é efetivamente entregue e se a etapa de publicação foi executada. Se apenas `publicado_em` mudou, compare a última tentativa, a última confirmação e a cobertura antes de registrar recuperação da coleta.

## Preparação da atualização do candidato

**Preparação já autorizada no workspace.** A versão nova é composta pelo código Laravel, views e assets compilados aprovados. Identifique a versão pelo commit de base e pela lista revisada das alterações locais, incluindo os novos arquivos ainda fora do índice. Um pacote gerado só com o commit de base perderia essas alterações. No host do candidato, o responsável pode conferir a versão lado a lado com a prévia de transferência. Revise as diferenças antes de autorizar qualquer cópia. O teste HTTP autenticado e o acesso real às publicações, ao banco ou ao estado dos serviços dependem das autorizações do operador no host.

**Corte do candidato exige autorização específica.** Identifique o usuário efetivo e o mecanismo atual que mantém a porta 8087. Faça uma cópia consistente do SQLite pelo procedimento aprovado e guarde cópias privadas da configuração e dos arquivos de aplicação que serão substituídos. Registre também arquivos novos para uma eventual reversão. Preserve o próprio banco, a conta, o provedor real, o `APP_KEY`, a configuração, os caminhos das publicações e os dados em `storage` e `var`. Preserve o candidato em loopback e a homologação em 8086. Só depois de aprovada a prévia, promova código e assets pela rotina de release do candidato e regenere os caches de configuração e rotas a partir da configuração existente. Caso a aplicação precise recarregar, use exclusivamente seu mecanismo atual de inicialização em uma janela aprovada.

**Reversão do candidato exige autorização específica.** Mantenha a release anterior pronta. Restaure o código, os assets e o manifesto anteriores pela mesma rotina, regenere os caches a partir da configuração preservada e confirme o acesso em 8087. Restaure o banco somente se houver uma necessidade independente aprovada. Esta atualização não requer migrações.

## Execução administrativa · bloco único

O bloco define funções independentes. A verificação pública pode ser executada em estação com rede autorizada. A prévia deve rodar sob o usuário autorizado do candidato e exige uma release já preparada em diretório separado. Para os testes HTTP, use o host autorizado ou um túnel aprovado. Digite senhas no prompt do `curl` e confira os corpos somente no navegador aprovado. A triagem aceita apenas nomes de unidades e caminhos de publicações sanitizadas já autorizados. O limite de requisições do candidato permanece ativo.

```bash
public_endpoint() {
    local host=dubay-web.spacesolutionsce.com ip=173.249.27.52 cert
    dig +time=3 +tries=1 "$host" A +noall +comments +answer
    dig +time=3 +tries=1 "$host" AAAA +noall +comments +answer
    public_request "http://$host/"
    public_request "https://$host/"
    public_request --resolve "$host:80:$ip" "http://$host/"
    public_request --resolve "$host:443:$ip" "https://$host/"
    if cert=$(timeout 10 openssl s_client -connect "$ip:443" -servername "$host" \
        -verify_hostname "$host" -verify_return_error -showcerts </dev/null); then
        printf '%s\n' "$cert" | openssl x509 -noout -subject -issuer -dates -ext subjectAltName
    fi
}

public_request() {
    # Sem seguir redirecionamentos. Exibe apenas status, destino e IP remoto.
    curl -q --noproxy '*' -sSI --max-time 10 \
        -w 'Resultado %{http_code} | IP %{remote_ip}\n' "$@" |
        awk 'tolower($0) ~ /^http\/|^location:/ || /^Resultado/'
}

preview_candidate() {
    local release target=/home/dubay_web_candidato
    read -r -p 'Diretório separado da release aprovada: ' release
    test -d "$release/public/build" && test -f "$release/public/build/manifest.json" || return 1
    rsync -nric --itemize-changes -- \
        "$release/app" "$release/config" "$release/resources" "$release/routes" "$target/"
    rsync -nric --itemize-changes -- "$release/public/build/" "$target/public/build/"
}

probe() {
    local expected="$1"
    local url="$2"
    shift 2
    curl -q --noproxy '*' -sS --max-time 10 -o /dev/null -D - \
        -w "HTTP obtido %{http_code} | esperado ${expected}\n" "$@" "$url" |
        awk 'tolower($0) ~ /^cache-control:|^www-authenticate:/ || /^HTTP obtido/'
}

probe_candidate() {
    local base=http://127.0.0.1:8087 admin other
    curl -q --noproxy '*' -fsS --max-time 10 -o /dev/null "$base/up" || return 1
    read -r -p 'Conta administrativa aprovada: ' admin
    [ -n "$admin" ] || return 1
    read -r -p 'Conta de teste sem perfil administrativo (opcional): ' other
    probe 401 "$base/admin/dashboard"
    probe 401 "$base/admin/diagnostico-financeiro"
    # Digite uma senha deliberadamente inválida no teste 401 abaixo.
    probe 401 "$base/admin/dashboard" --user "$admin"
    if [ -n "$other" ]; then
        probe 403 "$base/admin/dashboard" --user "$other"
    fi
    probe 200 "$base/admin/dashboard?month=2026-12" --user "$admin"
    probe 200 "$base/admin/dashboard?month=2026-12&unit_id=santa_quiteria" --user "$admin"
    probe 200 "$base/admin/dashboard?month=2026-12&unit_id=sobral" --user "$admin"
    probe 422 "$base/admin/dashboard?month=2026-12&unit_id=invalid-stage9" --user "$admin"
    probe 422 "$base/admin/dashboard?month=invalid-stage9" --user "$admin"
    probe 200 "$base/admin/diagnostico-financeiro" --user "$admin"
}

observe_collection() {
    local fin_timer rev_timer fin_service rev_service full reduced
    read -r -p 'Timer financeiro aprovado: ' fin_timer
    read -r -p 'Timer de revisão aprovado: ' rev_timer
    read -r -p 'Serviço financeiro aprovado: ' fin_service
    read -r -p 'Serviço de revisão aprovado: ' rev_service
    if [ -n "$fin_timer" ] && [ -n "$rev_timer" ] && [ -n "$fin_service" ] && [ -n "$rev_service" ]; then
        systemctl show --no-pager -p ActiveState -p SubState -p LastTriggerUSec \
            -p NextElapseUSecRealtime -- "$fin_timer" "$rev_timer"
        systemctl show --no-pager -p ActiveState -p Result -p ExecMainCode \
            -p ExecMainStatus -p ExecMainExitTimestamp -- "$fin_service" "$rev_service"
    fi
    read -r -p 'Exportação completa sanitizada autorizada: ' full
    read -r -p 'Exportação reduzida sanitizada autorizada: ' reduced
    [ -r "$full" ] && [ -r "$reduced" ] || return 1
    python3 - "$full" "$reduced" <<'PY'
from collections import Counter
from datetime import datetime
import json
import os
import sys

def version(stat):
    return stat.st_dev, stat.st_ino, stat.st_size, stat.st_mtime_ns

def load(path):
    with open(path, encoding="utf-8") as stream:
        before = os.fstat(stream.fileno())
        data = json.load(stream)
        if version(os.fstat(stream.fileno())) != version(before):
            raise ValueError()
    return data, version(before)

def timestamp_max(rows, field):
    dates = [datetime.fromisoformat(r[field]) for r in rows if r.get(field)]
    return max(dates).isoformat() if dates else None

try:
    paths = sys.argv[1:]
    (full, full_version), (reduced, reduced_version) = [load(path) for path in paths]
    if [version(os.stat(path)) for path in paths] != [full_version, reduced_version]:
        print("Publicação trocada durante a leitura. Repita após a janela.")
        sys.exit(2)
    common = ("versao", "origem", "fuso", "publicado_em", "periodo")
    def projection(data):
        rows = sorted(
            data["indicadores_diarios"],
            key=lambda row: (row["unidade"], row["data_referencia"], row["indicador"]),
        )
        return json.dumps({**{field: data[field] for field in common}, "rows": rows}, sort_keys=True)

    parity = projection(full) == projection(reduced)
    report = []
    for variant, data in (("completa", full), ("reduzida", reduced)):
        rows = data["indicadores_diarios"]
        report.append({
            "variante": variant,
            "periodo": data["periodo"],
            "publicado_em": data["publicado_em"],
            "ultima_tentativa": timestamp_max(rows, "ultima_tentativa_em"),
            "ultima_coleta_valida": timestamp_max(
                [row for row in rows if type(row.get("valor_centavos")) is int], "coletado_em"
            ),
            "estados": dict(Counter(row["estado"] for row in rows)),
        })
    print(json.dumps({"paridade": parity, "publicacoes": report}, ensure_ascii=False))
    sys.exit(0 if parity else 2)
except (OSError, ValueError, KeyError, TypeError):
    print("Não foi possível comparar as publicações autorizadas.", file=sys.stderr)
    sys.exit(2)
PY
}

# Execute cada função somente no ambiente e com a autorização indicados.
# public_endpoint
# preview_candidate
# probe_candidate
# observe_collection
```

No navegador, compare as tabelas das duas unidades com a seleção geral. No caso autenticado espere `private, no-store`. Para a auditoria de **03 a 07/12**, use as evidências autorizadas existentes e registre, em área privada, o recorte por unidade, data e rubrica, o instante de cada observação e o resultado da comparação em centavos. Para cada célula, coteje o estado, a coleta válida e a última tentativa entre a publicação, o dashboard e a evidência. Classifique cada chave como correspondente, indisponível preservada, divergente ou sem evidência comparável. Registre diferenças de horário e fechamento em 07/12 antes de atribuir divergência financeira. Se nenhum registro desatualizado estiver presente, registre **não observado no candidato** e mantenha o teste sintético como evidência separada. No relatório, publique apenas totais por categoria e lacunas.

Execute `observe_collection` antes e depois de uma janela já agendada. Execute `php artisan dubay:validate-export` no candidato autorizado para validar a estrutura da completa. Uma nova publicação exige paridade, validação estrutural e verificação dos estados e horários. Preserve a última dupla válida pelo procedimento privado já aprovado do publicador, antes de qualquer troca. Uma análise que observe gerações desencontradas deve ser repetida depois da janela. Se a divergência persistir, ou um arquivo estiver ausente ou inválido, o operador deve interromper o aceite e seguir a reversão aprovada. O procedimento de observação não escreve arquivos nem troca publicações.

## Verificação executada no workspace

- PHPUnit com SQLite em memória e fixtures sintéticas. **66 testes e 948 asserções aprovados**, incluindo autenticação e filtro por unidade, conferência de cada estado por célula no HTML e substituição atômica de arquivos sintéticos entre escopos do provedor.
- Build do Vite, sintaxe PHP, Pint dos arquivos alterados, checagem do diff e sintaxe Bash do bloco manual aprovados.
- O Pint geral sinalizou diferenças preexistentes em `app/Models/User.php`, `bootstrap/providers.php`, `config/auth.php` e `database/factories/UserFactory.php`. Os quatro arquivos coincidem com o commit de referência.
- O bloco manual está preparado. A execução no host do candidato e a triagem dos serviços não foram realizadas nesta retomada.

Em 13/12/2026, a suíte isolada foi executada novamente. **66 testes e 949 asserções passaram**, incluindo a precisão em centavos no diagnóstico. O build, o lint PHP, o Pint direcionado, as verificações de diff e a sintaxe do Bash passaram. O Pint geral retornou os mesmos quatro desvios preexistentes. O comparador do bloco administrativo foi exercitado com publicações sintéticas pareadas, uma divergência exata de um centavo e um JSON inválido, sem imprimir valores financeiros. A atualização do candidato e a observação do agendamento aguardam o responsável autorizado.

## Checklist local da etapa 9

O ponto de partida informado era **4/10** e o detalhamento oficial desses dez itens não constava nos materiais acessíveis. A classificação abaixo é a consolidação local. Os quatro primeiros itens registram evidência do responsável pelo candidato.

| # | Verificação | Estado |
|---|---|---|
| 1 | Provedor real, duas unidades e competência identificada | Concluído no candidato, conforme evidência fornecida |
| 2 | Integridade, estados e conciliação de cartão dentro da cobertura | Concluído no candidato, com três recortes incompletos registrados |
| 3 | Igualdade entre publicações completa e reduzida para as rubricas | Concluído no candidato, conforme evidência fornecida |
| 4 | Comparação amostral de 01 e 02/12 | Concluído no candidato, restrito ao recorte auditado |
| 5 | Filtros, recortes e renderização de estados por célula com fixture | Concluído localmente |
| 6 | Acesso HTTP autenticado, filtros e conferência visual com dados reais no candidato | Concluído conforme relato, incluindo continuidade do contador. A auditoria financeira segue no item 7. |
| 7 | Lacunas diárias, período posterior a 07/12 e escopo do aceite financeiro | Parcial. Cotejo com os arquivos de auditoria concluído em 84 registros, dos quais 11 não comparáveis. Falta a validação independente no AppBarber. |
| 8 | Atualização automática e leitura da publicação seguinte | Parcial, com troca atômica testada no consumidor e agendamento operacional pendente |
| 9 | Causa e diagnóstico dos serviços de coleta | Pendente de triagem operacional, com procedimento preparado |
| 10 | Suíte isolada, build, lint e verificações Git | Concluído localmente, com desvios preexistentes do Pint geral registrados |

### Comparação com os requisitos disponíveis

| Fonte autorizada | Requisito verificável | Estado local |
|---|---|---|
| `INTEGRACAO_DADOS_REAIS.md` | Adaptador da projeção privada, origem e cobertura explícitas, distinção entre rubricas diárias e KPIs | Itens 1–3 e 5. Confirmado para a fotografia relatada e nos testes sintéticos. |
| `INTEGRACAO_DADOS_REAIS.md` e `RECONCILIACAO_FINANCEIRA.md` | Aceite em dois períodos fechados, confronto com a fonte oficial e distinção entre reserva, cobrança e recebimento | Itens 4 e 7. Cotejo de 01–07/12 registrado. Falta a conferência independente dos períodos fechados no AppBarber. |
| `VIABILIDADE_COLETA_RETROATIVA.md` e `COBERTURA_HISTORICA.md` | Manter lacunas e cobertura por partição, sem converter ausência em zero | Itens 2, 5 e 7. Os estados são preservados. Falta evidência detalhada da janela restante. |
| `INTEGRACAO_DADOS_REAIS.md` e código do exportador autorizado | Entrega controlada, preservação da última versão válida e distinção entre publicação e coleta | Itens 8 e 9. Comportamento de leitura comprovado localmente. Cadência, paridade após nova janela e retenção no host ainda precisam de comprovação. |
| `IMPLANTACAO_DUBAY_SUBDOMINIO.md` | Acesso administrativo autenticado, TLS e teste externo | Acesso e limite aprovados no candidato. O responsável informou HTTP 301, HTTPS `/up` 200, Racha 401 e renovação TLS simulada aprovada. O aceite da release definitiva continua pendente. |

O fechamento da etapa depende do aceite do candidato e do diagnóstico operacional. A verificação autenticada exige acesso aprovado e execução pelo responsável. A obtenção das evidências de cobertura e da automação exige fonte sanitizada autorizada. Alterar serviços, timers, credenciais, configurações do candidato ou disparar coleta depende de autorização específica.

Na retomada para entrega, a prévia do candidato ficou impedida por falta de leitura autorizada. A tentativa passiva voltou com sete pendências: os dois timers, os dois serviços, as duas publicações e a paridade. Nenhum item do checklist da etapa 9 mudou de estado. [Procedimento para o responsável](dubay-003-entrega.md#procedimento-único-para-concluir-a-entrega)

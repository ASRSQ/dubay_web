<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dubay · Gestão</title>
<style>
body{background:#f5f5f2;color:#082754;font:16px/1.6 system-ui;margin:auto;max-width:980px;padding:24px}
header,section{background:white;padding:22px;border-radius:12px;margin:16px 0}
header,form,nav{display:flex;align-items:center;gap:14px;flex-wrap:wrap}
header{background:#082754;color:#d8bf86;font:26px Georgia;letter-spacing:4px;justify-content:space-between}
input,select,button,a{border:1px solid #e1e4e7;background:white;color:#082754;border-radius:6px;padding:10px;font:15px system-ui;max-width:100%;box-sizing:border-box}
button{color:white;background:#082754;cursor:pointer}
h1,h2{font-family:Georgia}
</style>
</head>
<body>
<header>DUBAY<form method="post" action="{{ route('logout') }}">@csrf<button>Sair</button></form></header>
@isset($users)
<a href="{{ route('admin.dashboard') }}">Voltar ao painel</a>
<h1>Usuários e permissões</h1>
<p>Gestores têm acesso às unidades selecionadas. Para barbeiros, o vínculo com o profissional determina a unidade. O administrador geral é definido pelo servidor.</p>
<div role="status">{{ session('status') ?? $errors->first() }}</div>
@foreach($users->reject(fn($user) => $user->isDashboardAdmin())->prepend(null) as $account)
<section>
<h2>{{ $account ? $account->name.' · '.$account->email : 'Novo usuário' }}</h2>
<form method="post" action="{{ route('users.save') }}">
    @csrf
    @if($account)
        <input type="hidden" name="id" value="{{ $account->id }}">
    @else
        <label>Nome <input name="name" required></label>
        <label>E-mail <input type="email" name="email" required></label>
        <label>Senha (mín. 12 caracteres) <input type="password" autocomplete="new-password" name="password" minlength="12" required></label>
        <label>Confirme a senha <input type="password" autocomplete="new-password" name="password_confirmation" required></label>
    @endif
    <label>Perfil <select name="role">
        @foreach(['disabled'=>'Sem acesso','manager'=>'Gestor','barber'=>'Barbeiro'] as $key=>$label)
            <option value="{{ $key }}" @selected(($account?->dashboard_access['role'] ?? '') === $key)>{{ $label }}</option>
        @endforeach
    </select></label>
    @foreach($units as $id=>$label)
        <label><input type="checkbox" name="units[]" value="{{ $id }}" @checked(in_array($id,$account?->dashboard_access['units'] ?? []))>{{ $label }}</label>
    @endforeach
    <select aria-label="Profissional" name="professional">
        <option value="">Selecione o profissional</option>
        @foreach($professionals as $id=>$label)
            <option value="{{ $id }}" @selected(($account?->dashboard_access['professional'] ?? '') === $id)>{{ $label }}</option>
        @endforeach
    </select>
    <button>Salvar</button>
</form>
</section>
@endforeach
@else
<nav>@foreach($units as $id=>$label)<a href="{{ route('panel',['unit_id'=>$id]) }}">{{ $label }}</a>@endforeach</nav>
<h1>{{ $units[$unit] }}</h1>
<p>Resultados · {{ $period }}</p>
@forelse($rows as $row)
<section><h2>{{ $row['name'] }}</h2>
Clientes atendidos · {{ $row['values']['clientes_atendidos'] ?? '—' }}<br>
@foreach(['ticket_medio'=>'Ticket médio','profissionais_servicos_valor'=>'Serviços','profissionais_produtos_valor'=>'Produtos'] as $metric=>$label)
{{ $label }} · {{ isset($row['values'][$metric]) ? 'R$ '.number_format($row['values'][$metric]/100,2,',','.') : '—' }}<br>
@endforeach
</section>
@empty
<p>Nenhum resultado disponível.</p>
@endforelse
<h2>Metas de {{ now()->format('m/Y') }}</h2>
@forelse($goals as $goal)
<p>{{ \App\Models\AdminGoal::METRICS[$goal->metric_key]['label'] }} · {{ number_format($goal->target_value,2,',','.') }}</p>
@empty
<p>Nenhuma meta cadastrada.</p>
@endforelse
@endisset
</body>
</html>

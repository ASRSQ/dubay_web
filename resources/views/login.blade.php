<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Acessar painel · Dubay</title>
<style>
*{box-sizing:border-box}
body{margin:0;color:#082754;background:#f5f5f2;font:16px/1.5 system-ui,sans-serif;display:grid;grid-template-columns:1fr 1fr;min-height:100svh}
header,main{display:grid;place-items:center;position:relative;padding:64px 32px}
header{background:#082754;color:white;text-align:center}
header:before{content:"";position:absolute;inset:30px;border:1px solid #d8bf8644;pointer-events:none}
.brand{font:clamp(64px,6.6vw,120px)/1 Georgia,serif;letter-spacing:.1em;padding-left:.1em;color:#d8bf86}
small{display:block;color:#d8bf86;letter-spacing:.39em;font-size:12px;margin:10px 0 0}
i{display:flex;align-items:center;justify-content:center;gap:12px;color:#c3a369;font:12px Georgia;margin:52px auto 34px}
i:before,i:after{content:"";width:64px;height:1px;background:#c3a369}
h1,h2,p{margin:0}
h1{font:normal clamp(30px,2.65vw,52px)/1.2 Georgia,serif}
header p{color:#d5ddea;margin-top:12px}
form{width:min(100%,404px)}
h2{font:normal 48px/1.2 Georgia,serif;letter-spacing:-.03em}
h2:before{content:"";display:block;width:44px;height:3px;background:#c3a369;margin-bottom:20px}
form p{color:#56667d;margin:6px 0 36px}
label{display:block;font-size:14px;font-weight:600;margin:20px 0 8px}
input,button{font:inherit;color:inherit}
input:not([type=checkbox]){background:white;border:1px solid #d7dce3;padding:0 46px 0 16px;width:100%;height:54px;border-radius:9px}
input::placeholder{color:#758195}
:focus-visible{outline:3px solid #c3a369;outline-offset:2px}
.field{position:relative}
button{border:none;cursor:pointer;background:transparent}
#eye{position:absolute;right:3px;top:3px;width:48px;height:48px;display:grid;place-items:center}
#eye[aria-pressed=false] path:last-child{display:none}
.remember{display:flex;align-items:center;gap:9px;font-weight:400;margin:20px 0 28px}
input[type=checkbox]{accent-color:#082754;width:17px;height:17px;margin:0}
button[type=submit]{background:#082754;color:white;font-weight:600;width:100%;padding:16px;border-radius:9px}
button[type=submit]:hover{background:#10376b}
footer{position:absolute;bottom:28px;color:#657287;font-size:12px}
[role=alert]{color:#963422;font-size:14px;margin-top:-16px}
@media(max-width:800px){
body{grid-template-columns:1fr;grid-template-rows:auto 1fr}
header{padding:38px 16px}
header:before{inset:12px}
.brand{font-size:52px}
small{font-size:9px}
header p,i{display:none}
h1{font-size:21px;margin-top:18px}
main{padding:32px 26px 72px}
h2{font-size:38px}
h2:before{margin-bottom:12px}
form p{margin-bottom:24px}
footer{bottom:20px}
}
</style>
</head>
<body>
<header>
    <div>
        <div class="brand">DUBAY</div>
        <small>IMAGEM MASCULINA</small>
        <i aria-hidden="true">◆</i>
        <h1>Inteligência comercial</h1>
        <p>Gestão, desempenho e evolução do seu negócio.</p>
    </div>
</header>
<main>
    <form method="post" action="{{ route('login.store') }}">
        @csrf
        <h2>Bem-vindo</h2>
        <p>Acesse seu painel de gestão</p>
        @if(isset($warning) || $errors->any())
            <div role="alert">{{ $warning ?? $errors->first() }}</div>
        @endif
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" autocomplete="username" required placeholder="seu@email.com" value="{{ old('email') }}">
        <label for="password">Senha</label>
        <div class="field">
            <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Digite sua senha">
            <button type="button" id="eye" aria-label="Mostrar senha" aria-pressed="false">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3.3"/><path d="M3 3L21 21"/>
                </svg>
            </button>
        </div>
        <label class="remember"><input type="checkbox" name="remember" value="1"> Lembrar-me</label>
        <button type="submit">Acessar painel</button>
    </form>
    <footer>Desenvolvido por Space Solutions</footer>
</main>
<script>
const eye = document.querySelector('#eye'), password = document.querySelector('#password');
eye.addEventListener('click', () => {
    const visible = password.type === 'password';
    password.type = visible ? 'text' : 'password';
    eye.setAttribute('aria-pressed', String(visible));
    eye.setAttribute('aria-label', visible ? 'Ocultar senha' : 'Mostrar senha');
});
</script>
</body>
</html>

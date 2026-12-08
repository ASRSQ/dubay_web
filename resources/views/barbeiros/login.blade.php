<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Entrar') }} · DUBAY</title>
    @vite('resources/css/barbeiros/dashboard.css')
</head>
<body class="barbeiros-body">
    <main class="barbeiros-login">
        <section class="barbeiros-login-card" aria-labelledby="barbeiros-login-title">
            <a class="barbeiros-login-brand" href="{{ url('/') }}" aria-label="DUBAY">DUBAY</a>
            <p class="barbeiros-login-eyebrow">{{ __('Área profissional') }}</p>
            <h1 class="barbeiros-login-title" id="barbeiros-login-title">{{ __('Acesse seu painel') }}</h1>
            <p class="barbeiros-login-description">{{ __('Entre com as credenciais da sua conta profissional.') }}</p>

            <form class="barbeiros-login-form" aria-describedby="barbeiros-login-notice">
                <label for="barbeiros-login-email">{{ __('E-mail') }}</label>
                <input id="barbeiros-login-email" type="email" autocomplete="username" disabled>

                <label for="barbeiros-login-password">{{ __('Senha') }}</label>
                <input id="barbeiros-login-password" type="password" autocomplete="current-password" disabled>

                <button class="barbeiros-login-submit" type="button" disabled>{{ __('Entrar') }}</button>
            </form>

            <p class="barbeiros-login-notice" id="barbeiros-login-notice" role="status">
                {{ __('Tela demonstrativa. O acesso ainda não está configurado.') }}
            </p>

            @if (app()->environment('local'))
                <a class="barbeiros-login-preview" href="{{ route('barbeiros.preview') }}">
                    {{ __('Visualizar painel') }}
                </a>
            @endif
        </section>
    </main>
</body>
</html>

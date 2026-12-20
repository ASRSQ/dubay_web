<?php

use App\Services\DubayApi\DubayDataProvider;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('dubay:validate-export', function (DubayDataProvider $provider) {
    if (config('dubay.data_driver') !== 'real') {
        $this->error('Selecione o provedor real antes de validar a exportação.');

        return 1;
    }

    $indicators = $provider->fetch('get_indicators');
    $units = $provider->fetch('get_units');
    if ($indicators->status !== 200 || $units->status !== 200
        || ! array_key_exists('source_coverage', $indicators->payload['meta'])) {
        $this->error('Exportação completa indisponível ou incompatível.');

        return 1;
    }

    $this->info('Estrutura da exportação completa validada.');

    return 0;
})->purpose('Valida a estrutura da exportação completa sem exibir valores');

Artisan::command('dubay:admin:create', function () {
    $expected = config(app()->environment('production') ? 'dubay.production_admin_email' : 'dubay.homologation_admin_email');
    $data = [
        'name' => trim((string) $this->ask('Nome')),
        'email' => trim((string) $this->ask('E-mail')),
        'password' => $this->secret('Senha (mínimo 12 caracteres)', false),
        'password_confirmation' => $this->secret('Confirme a senha', false),
    ];
    if (!$expected || $expected !== $data['email'] || validator($data, [
        'name' => 'required|string|max:100',
        'email' => 'required|email|unique:users',
        'password' => 'required|string|min:12|confirmed',
    ])->fails()) {
        $this->error('Confira os dados e o e-mail administrativo configurado. Contas existentes são preservadas.');
        return 1;
    }
    unset($data['password_confirmation']);
    \App\Models\User::create($data);
    $this->info('Administrador criado.');
})->purpose('Cria o administrador configurado sem substituir contas existentes');

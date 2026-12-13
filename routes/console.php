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

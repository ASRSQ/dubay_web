<?php

namespace App\Services\DubayApi;

interface DubayDataProvider
{
    public function fetch(string $operationId, array $filters = []): DubayResult;
}

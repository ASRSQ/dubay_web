<?php

namespace App\Services\DubayApi;

final readonly class DubayResult
{
    public function __construct(public int $status, public array $payload) {}
}

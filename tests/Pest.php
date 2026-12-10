<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function (): void {
        Http::fake([
            'https://api.pwnedpasswords.com/*' => Http::response('', 200),
        ]);
    })
    ->in('Feature');

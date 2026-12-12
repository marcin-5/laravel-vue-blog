<?php

use App\Support\Admin\ExceptionPreviewBuilder;
use App\Support\Admin\SensitiveTextRedactor;

it('normalizes the first exception line and excludes the stack trace', function () {
    $builder = new ExceptionPreviewBuilder(new SensitiveTextRedactor);

    $preview = $builder->build("  Authentication\tfailed\x00  password=secret\r\n#0 /srv/app/Handler.php");

    expect($preview)
        ->toBe('Authentication failed password=[REDACTED]')
        ->not->toContain('Handler.php');
});

it('keeps short previews unchanged', function () {
    $builder = new ExceptionPreviewBuilder(new SensitiveTextRedactor);

    expect($builder->build('Connection refused'))
        ->toBe('Connection refused');
});

it('redacts before truncating a long preview to five hundred characters', function () {
    $builder = new ExceptionPreviewBuilder(new SensitiveTextRedactor);
    $exception = str_repeat('A', 450) . ' password="secret-value", ' . str_repeat('B', 100);

    $preview = $builder->build($exception);

    expect(mb_strlen($preview))
        ->toBe(500)
        ->and($preview)
        ->toEndWith('…')
        ->toContain('[REDACTED]')
        ->not->toContain('secret-value');
});

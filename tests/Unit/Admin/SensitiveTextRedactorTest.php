<?php

use App\Support\Admin\SensitiveTextRedactor;

it('completely redacts values for credential labels', function () {
    $redactor = new SensitiveTextRedactor;
    $examples = [
        'password=private-password' => 'password=[REDACTED]',
        'Bearer private-bearer-token' => 'Bearer [REDACTED]',
        'token=private-token' => 'token=[REDACTED]',
        'api_key=private-api-key' => 'api_key=[REDACTED]',
        'secret=private-secret' => 'secret=[REDACTED]',
        'csrf_token=private-csrf-token' => 'csrf_token=[REDACTED]',
        '_token=private-form-token' => '_token=[REDACTED]',
        'Authorization: Basic private-authorization' => 'Authorization: [REDACTED]',
        'Cookie: session=private-cookie; HttpOnly' => 'Cookie: [REDACTED]',
        'Set-Cookie: session=private-cookie; HttpOnly' => 'Set-Cookie: [REDACTED]',
        'cookie="session-secret" %s' => 'cookie=[REDACTED] %s',
        'session_id=private-session' => 'session_id=[REDACTED]',
        'sessionid=private-session' => 'sessionid=[REDACTED]',
        'form_data={"email":"private@example.com"}' => 'form_data=[REDACTED]',
        'request_body={"token":"private-body-token"}' => 'request_body=[REDACTED]',
    ];

    foreach ($examples as $input => $expected) {
        expect($redactor->redact($input))->toBe($expected);
    }
});

it('partially masks email addresses while preserving the first local character and domain', function () {
    $redactor = new SensitiveTextRedactor;

    expect($redactor->redact('SMTP rejected user.name@example.com'))
        ->toBe('SMTP rejected u***@example.com');
});

it('partially masks IPv4 addresses while retaining two leading and the last octet', function () {
    $redactor = new SensitiveTextRedactor;

    expect($redactor->redact('Clients 192.168.1.5 and 10.0.0.1'))
        ->toBe('Clients 192.168.***.5 and 10.0.***.1');
});

it('partially masks IPv6 addresses while retaining the outermost segments', function () {
    $redactor = new SensitiveTextRedactor;

    expect($redactor->redact('Clients 2001:db8:0:0:0:0:0:1 and 2001:db8::2'))
        ->toBe('Clients 2001:***:1 and 2001:***:2');
});

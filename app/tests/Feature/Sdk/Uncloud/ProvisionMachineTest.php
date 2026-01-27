<?php

use App\Sdk\Uncloud\Requests\ProvisionMachine;
use App\Sdk\Uncloud\Uncloud;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

test('provision machine sends correct request', function () {
    $mockClient = new MockClient([
        ProvisionMachine::class => MockResponse::make([], 201),
    ]);

    $sdk = new Uncloud('http://localhost:8080', 'test-token');
    $sdk->withMockClient($mockClient);

    $sdk->provisionMachine(
        host: '192.168.1.100',
        name: 'my-server',
        user: 'ubuntu',
        port: 22,
        sshKey: "-----BEGIN OPENSSH PRIVATE KEY-----\n...\n-----END OPENSSH PRIVATE KEY-----",
        publicIP: 'auto',
    );

    $mockClient->assertSent(function (ProvisionMachine $request) {
        $body = $request->body()->all();

        expect($body['host'])->toBe('192.168.1.100');
        expect($body['name'])->toBe('my-server');
        expect($body['user'])->toBe('ubuntu');
        expect($body['port'])->toBe(22);
        expect($body['sshKey'])->toContain('BEGIN OPENSSH PRIVATE KEY');
        expect($body['publicIP'])->toBe('auto');

        return true;
    });
});

test('provision machine only sends provided fields', function () {
    $mockClient = new MockClient([
        ProvisionMachine::class => MockResponse::make([], 201),
    ]);

    $sdk = new Uncloud('http://localhost:8080', 'test-token');
    $sdk->withMockClient($mockClient);

    $sdk->provisionMachine(host: '10.0.0.1');

    $mockClient->assertSent(function (ProvisionMachine $request) {
        $body = $request->body()->all();

        expect($body)->toBe(['host' => '10.0.0.1']);

        return true;
    });
});

test('provision machine can use key path instead of key content', function () {
    $mockClient = new MockClient([
        ProvisionMachine::class => MockResponse::make([], 201),
    ]);

    $sdk = new Uncloud('http://localhost:8080', 'test-token');
    $sdk->withMockClient($mockClient);

    $sdk->provisionMachine(
        host: '192.168.1.50',
        keyPath: '/root/.ssh/id_rsa',
    );

    $mockClient->assertSent(function (ProvisionMachine $request) {
        $body = $request->body()->all();

        expect($body['host'])->toBe('192.168.1.50');
        expect($body['keyPath'])->toBe('/root/.ssh/id_rsa');
        expect($body)->not->toHaveKey('sshKey');

        return true;
    });
});

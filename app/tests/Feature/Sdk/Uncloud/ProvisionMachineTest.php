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

    $host = '192.168.1.100';
    $name = 'my-server';
    $user = 'ubuntu';
    $port = 22;
    $publicIP = 'auto';

    $sdk->provisionMachine(
        host: $host,
        name: $name,
        user: $user,
        port: $port,
        sshKey: "-----BEGIN OPENSSH PRIVATE KEY-----\n...\n-----END OPENSSH PRIVATE KEY-----",
        publicIP: $publicIP,
    );

    $mockClient->assertSent(function (ProvisionMachine $request) use ($host, $name, $user, $port, $publicIP) {
        $body = $request->body()->all();

        expect($body['host'])->toBe($host);
        expect($body['name'])->toBe($name);
        expect($body['user'])->toBe($user);
        expect($body['port'])->toBe($port);
        expect($body['sshKey'])->toContain('BEGIN OPENSSH PRIVATE KEY');
        expect($body['publicIP'])->toBe($publicIP);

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

    $host = '192.168.1.50';
    $keyPath = '/root/.ssh/id_rsa';

    $sdk->provisionMachine(
        host: $host,
        keyPath: $keyPath,
    );

    $mockClient->assertSent(function (ProvisionMachine $request) use ($host, $keyPath) {
        $body = $request->body()->all();

        expect($body['host'])->toBe($host);
        expect($body['keyPath'])->toBe($keyPath);
        expect($body)->not->toHaveKey('sshKey');

        return true;
    });
});

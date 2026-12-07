<?php

namespace tests\Unit\Domain\Assistant;

use app\Domain\Assistant\AssistantClient;
use PHPUnit\Framework\TestCase;

final class AssistantClientTest extends TestCase
{
    public function testReturnsEnabledModules(): void
    {
        $client = new AssistantClient(12, [
            'widget_modules' => ['courses', 'support'],
        ]);

        self::assertSame(['courses', 'support'], $client->enabledModules());
    }

    public function testParsesAllowedHostsFromDomains(): void
    {
        $client = new AssistantClient(12, [
            'domain' => 'https://example.com,sub.example.org/path, ,',
        ]);

        self::assertSame(['example.com', 'sub.example.org'], $client->allowedHosts());
    }

    public function testChecksAllowedHost(): void
    {
        $client = new AssistantClient(12, [
            'domain' => 'https://example.com,https://sub.example.org/path',
        ]);

        self::assertTrue($client->allowsHost('example.com'));
        self::assertFalse($client->allowsHost('shop.example.com'));
        self::assertFalse($client->allowsHost('www.example.com'));
        self::assertFalse($client->allowsHost('evil.example'));
    }

    public function testWildcardOnlyAllowsProperSubdomains(): void
    {
        $client = new AssistantClient(77, ['domain' => '*.example.com']);
        foreach (['shop.example.com', 'a.b.example.com', 'SHOP.EXAMPLE.COM.'] as $host) {
            self::assertTrue($client->allowsHost($host), $host);
        }
        foreach (['example.com', 'fakeexample.com', 'example.com.evil.test', '.example.com', 'a..example.com', '*.example.com', 'https://shop.example.com', ''] as $host) {
            self::assertFalse($client->allowsHost($host), $host);
        }
    }

    public function testNormalizesPatternsAndSupportsExplicitRoot(): void
    {
        $client = new AssistantClient(77, ['domain' => 'https://EXAMPLE.COM./path, https://*.EXAMPLE.COM:443/path, localhost, 127.0.0.1, [::1]']);
        self::assertSame(['example.com', '*.example.com', 'localhost', '127.0.0.1', '[::1]'], $client->allowedHosts());
        foreach (['example.com', 'shop.example.com', 'LOCALHOST', '127.0.0.1', '[::1]'] as $host) {
            self::assertTrue($client->allowsHost($host), $host);
        }
    }

    public function testRejectsInvalidWildcardPatterns(): void
    {
        foreach (['*', '*example.com', 'foo.*.example.com', '*.*.example.com', '*.localhost', '*.127.0.0.1', 'https://user@example.com', 'javascript://example.com', '-bad.example.com', 'foo..example.com'] as $pattern) {
            $client = new AssistantClient(77, ['domain' => $pattern]);
            self::assertSame([], $client->allowedHosts(), $pattern);
            self::assertFalse($client->allowsHost('shop.example.com'), $pattern);
        }
    }
}

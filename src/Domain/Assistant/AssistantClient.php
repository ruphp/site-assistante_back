<?php

namespace app\Domain\Assistant;

final class AssistantClient
{
    public function __construct(
        public readonly int $publicKey,
        public readonly array $params,
    ) {
    }

    public function enabledModules(): array
    {
        return $this->params['widget_modules'] ?? [];
    }

    public function allowedHosts(): array
    {
        $hosts = [];

        foreach (explode(',', (string)($this->params['domain'] ?? '')) as $domain) {
            $host = $this->hostFromDomain(trim($domain));

            if ($host !== '') {
                $hosts[] = $host;
            }
        }

        return $hosts;
    }

    public function allowsHost(string $host): bool
    {
        $host = $this->normalizeHost($host);
        if ($host === '') {
            return false;
        }

        foreach ($this->allowedHosts() as $allowed) {
            if ($allowed === $host) {
                return true;
            }
            if (str_starts_with($allowed, '*.')) {
                $suffix = substr($allowed, 1);
                if (strlen($host) > strlen($suffix) && str_ends_with($host, $suffix)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function hostFromDomain(string $domain): string
    {
        if ($domain === '') {
            return '';
        }

        $parts = parse_url(str_contains($domain, '://') ? $domain : 'https://' . $domain);
        if ($parts === false || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass'])) {
            return '';
        }

        $host = strtolower(rtrim($parts['host'] ?? '', '.'));
        if (str_starts_with($host, '*.')) {
            $base = substr($host, 2);
            return $this->normalizeHost($base) !== '' && str_contains($base, '.')
                && !filter_var($base, FILTER_VALIDATE_IP) ? '*.' . $base : '';
        }

        return $this->normalizeHost($host);
    }

    private function normalizeHost(string $host): string
    {
        $host = strtolower(rtrim($host, '.'));
        if (filter_var(trim($host, '[]'), FILTER_VALIDATE_IP)) {
            return $host;
        }
        if (strlen($host) > 253 || !preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)*$/D', $host)) {
            return '';
        }
        foreach (explode('.', $host) as $label) {
            if (strlen($label) > 63) {
                return '';
            }
        }
        return $host;
    }
}

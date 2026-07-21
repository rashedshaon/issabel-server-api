<?php

namespace App\Services\Network;

use InvalidArgumentException;

class UrlSecurityService
{
    public function assertAllowed($url, $allowPrivate = false, array $allowedDomains = [])
    {
        $parts = parse_url($url);
        if (!$parts || strtolower(isset($parts['scheme']) ? $parts['scheme'] : '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) { throw new InvalidArgumentException('Only credential-free HTTPS URLs are allowed.'); }
        $port = isset($parts['port']) ? (int) $parts['port'] : 443;
        if (!in_array($port, [443, 8443], true)) { throw new InvalidArgumentException('The URL port is not allowed.'); }
        $host = strtolower(rtrim($parts['host'], '.'));
        if ($allowedDomains && !$this->domainAllowed($host, $allowedDomains)) { throw new InvalidArgumentException('The URL domain is not allowed.'); }
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        $ips = [];
        foreach ((array) $records as $record) { if (!empty($record['ip'])) { $ips[]=$record['ip']; } if (!empty($record['ipv6'])) { $ips[]=$record['ipv6']; } }
        if (!$ips && filter_var($host, FILTER_VALIDATE_IP)) { $ips[]=$host; }
        if (!$ips) { throw new InvalidArgumentException('The URL hostname did not resolve.'); }
        if (!$allowPrivate) { foreach ($ips as $ip) { if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) { throw new InvalidArgumentException('Private, loopback, link-local, and reserved destinations are blocked.'); } } }
        return ['url'=>$url,'host'=>$host,'ips'=>array_values(array_unique($ips))];
    }

    private function domainAllowed($host, array $allowed)
    {
        foreach ($allowed as $domain) { $domain=strtolower(ltrim(trim($domain), '.')); if ($host===$domain || substr($host, -strlen('.'.$domain)) === '.'.$domain) { return true; } }
        return false;
    }
}

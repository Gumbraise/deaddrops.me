<?php

namespace App\Security;

use DeviceDetector\DeviceDetector;
use Symfony\Component\HttpFoundation\Request;

final class LoginContextFactory
{
    public function fromRequest(Request $request): LoginContext
    {
        $detector = new DeviceDetector((string) $request->headers->get('User-Agent', ''));
        $detector->discardBotInformation();
        $detector->parse();

        $client = $detector->getClient();
        $os = $detector->getOs();

        $browser = \is_array($client) && isset($client['name']) && '' !== $client['name'] && 'UNK' !== $client['name']
            ? trim($client['name'].' '.($client['version'] ?? ''))
            : 'Unknown browser';
        $operatingSystem = \is_array($os) && isset($os['name']) && '' !== $os['name'] && 'UNK' !== $os['name']
            ? trim($os['name'].' '.($os['version'] ?? ''))
            : 'Unknown system';

        $device = trim(implode(' ', array_filter([
            $detector->getBrandName(),
            $detector->getModel(),
        ])));
        $type = $detector->getDeviceName();
        $device = '' !== $device ? $device.('' !== $type ? ' ('.$type.')' : '') : ('' !== $type ? ucfirst($type) : 'Unknown device');

        return new LoginContext(
            at: new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
            ipAddress: $request->getClientIp(),
            browser: $browser,
            operatingSystem: $operatingSystem,
            device: $device,
        );
    }
}

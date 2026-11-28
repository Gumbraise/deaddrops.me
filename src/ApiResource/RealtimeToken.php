<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\State\Messaging\RealtimeTokenProvider;

/**
 * To receive messages live: open an EventSource on hubUrl?match=<topic> (URL-encoded) with "Authorization: Bearer <token>".
 * Events are JSON: {"type": "message", "message": {...}}, {"type": "read", ...}, {"type": "friend_request", ...}.
 */
#[ApiResource(
    shortName: 'RealtimeToken',
    operations: [
        new Get(
            uriTemplate: '/realtime/token',
            security: 'is_granted("ROLE_USER")',
            provider: RealtimeTokenProvider::class,
        ),
    ],
)]
final readonly class RealtimeToken
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $topic,
        public string $hubUrl,
        public string $token,
        public \DateTimeImmutable $expiresAt,
    ) {
    }
}

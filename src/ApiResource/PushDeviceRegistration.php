<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\Push\DeviceInput;
use App\State\Push\RegisterDeviceProcessor;
use App\State\Push\UnregisterDeviceProcessor;

/**
 * The phones that receive push notifications.
 */
#[ApiResource(
    shortName: 'PushDevice',
    operations: [
        new Post(
            uriTemplate: '/me/devices',
            status: 204,
            description: 'Registers the phone for push notifications (its FCM token). Call it at each start: it is idempotent.',
            security: 'is_granted("ROLE_USER")',
            input: DeviceInput::class,
            output: false,
            read: false,
            processor: RegisterDeviceProcessor::class,
        ),
        new Post(
            uriTemplate: '/me/devices/unregister',
            status: 204,
            description: 'Stops the push notifications on the phone, before logging out.',
            security: 'is_granted("ROLE_USER")',
            input: DeviceInput::class,
            output: false,
            read: false,
            processor: UnregisterDeviceProcessor::class,
        ),
    ],
)]
final class PushDeviceRegistration
{
}

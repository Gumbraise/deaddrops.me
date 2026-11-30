<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\Moderation\FlagInput;
use App\State\Moderation\FlagReportProcessor;

/**
 * Reporting a logbook entry to the moderators. It disappears at once for you; the moderators review it within 24
 * hours, and enough reports hide it for everyone in the meantime.
 */
#[ApiResource(
    shortName: 'ReportFlag',
    operations: [
        new Post(
            uriTemplate: '/reports/{id}/flag',
            status: 204,
            requirements: ['id' => '\d+'],
            description: 'Reports a logbook entry: "spam", "offensive", "dangerous", "personal_info" or "other".',
            security: 'is_granted("ROLE_USER")',
            input: FlagInput::class,
            output: false,
            read: false,
            processor: FlagReportProcessor::class,
        ),
    ],
)]
final readonly class ReportFlag
{
}

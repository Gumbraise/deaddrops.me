<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use App\DeaddropList\Input\ListItemsInput;
use App\DeaddropList\Input\ListNameInput;
use App\State\DeaddropList\DeaddropListProcessor;
use App\State\DeaddropList\DeaddropListProvider;

/**
 * The lists of drops of a subscriber. Premium: every operation needs the subscription.
 */
#[ApiResource(
    shortName: 'DeaddropList',
    operations: [
        new GetCollection(
            uriTemplate: '/lists',
            description: 'The lists of the user, most recently changed first.',
            paginationEnabled: false,
            security: 'is_granted("PREMIUM")',
            provider: DeaddropListProvider::class,
        ),
        new Get(
            uriTemplate: '/lists/{id}',
            security: 'is_granted("PREMIUM")',
            provider: DeaddropListProvider::class,
        ),
        new Post(
            uriTemplate: '/lists',
            name: 'deaddrop_list_create',
            description: 'Creates a list, with drops already in it when given.',
            security: 'is_granted("PREMIUM")',
            input: ListNameInput::class,
            read: false,
            processor: DeaddropListProcessor::class,
        ),
        new Post(
            uriTemplate: '/lists/{id}',
            name: 'deaddrop_list_rename',
            status: 200,
            description: 'Renames the list.',
            security: 'is_granted("PREMIUM")',
            input: ListNameInput::class,
            read: false,
            processor: DeaddropListProcessor::class,
        ),
        new Delete(
            uriTemplate: '/lists/{id}',
            name: 'deaddrop_list_delete',
            security: 'is_granted("PREMIUM")',
            read: false,
            processor: DeaddropListProcessor::class,
        ),
        new Post(
            uriTemplate: '/lists/{id}/deaddrops',
            name: 'deaddrop_list_add',
            description: 'Adds drops to the list, e.g. all the drops visible on the map. Drops already in it are skipped.',
            status: 200,
            security: 'is_granted("PREMIUM")',
            input: ListItemsInput::class,
            read: false,
            processor: DeaddropListProcessor::class,
        ),
        new Delete(
            uriTemplate: '/lists/{id}/deaddrops/{deaddropId}',
            name: 'deaddrop_list_remove',
            security: 'is_granted("PREMIUM")',
            read: false,
            processor: DeaddropListProcessor::class,
        ),
    ],
)]
final class DeaddropListView
{
    #[ApiProperty(identifier: true)]
    public int $id;
    public string $name;
    #[ApiProperty(description: 'Number of drops in the list.')]
    public int $count = 0;
    #[ApiProperty(description: 'After adding drops: how many were not in the list yet.')]
    public ?int $added = null;
    public \DateTimeImmutable $createdAt;
    public \DateTimeImmutable $updatedAt;
}

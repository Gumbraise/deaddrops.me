<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use App\State\Billing\AdMobCallbackProcessor;
use App\State\Billing\AdMobCallbackProvider;

/**
 * Server-side verification of the rewarded ads: AdMob calls this URL once an ad was watched. A GET signed by Google,
 * so there is no secret. It is answered at once, with an empty 200 (anything else is retried); the worker gives the tokens.
 */
#[ApiResource(
    shortName: 'AdMobCallback',
    operations: [
        new Get(
            uriTemplate: '/webhooks/admob',
            status: 200,
            output: false,
            // A GET that has an effect: AdMob chose the method
            write: true,
            provider: AdMobCallbackProvider::class,
            processor: AdMobCallbackProcessor::class,
            // The answer is empty: no negotiation on what AdMob's client accepts, and never the Swagger UI
            contentNegotiation: false,
            extraProperties: ['_api_disable_swagger_provider' => true],
            openapi: new Operation(
                summary: 'Reward callback of AdMob',
                description: 'Called by AdMob only: the query string is signed by Google.',
                parameters: [
                    new Parameter('ad_unit', 'query', 'Number of the ad unit'),
                    new Parameter('transaction_id', 'query', 'Identifier of the watched ad'),
                    new Parameter('user_id', 'query', 'Billing ID of the account'),
                    new Parameter('signature', 'query', 'ECDSA signature of what comes before it', required: true),
                    new Parameter('key_id', 'query', 'Key of Google used to sign', required: true),
                ],
            ),
        ),
    ],
)]
final readonly class AdMobCallback
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $transactionId,
        public string $billingId,
        public string $adUnit,
    ) {
    }
}

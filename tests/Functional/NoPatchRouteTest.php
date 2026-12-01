<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Routing\RouterInterface;

/**
 * The hosting firewall and some proxies refuse PATCH: the API changes things with POST (and DELETE) only.
 */
final class NoPatchRouteTest extends WebTestCase
{
    use FixturesTrait;
    use JsonApiTrait;

    public function testNoRouteAcceptsPatch(): void
    {
        $client = static::createClient();
        $router = static::getContainer()->get(RouterInterface::class);

        $patchRoutes = [];
        foreach ($router->getRouteCollection() as $name => $route) {
            if (\in_array('PATCH', $route->getMethods(), true)) {
                $patchRoutes[] = $name;
            }
        }
        self::assertSame([], $patchRoutes, 'Use POST instead of PATCH.');

        $this->client = $client;
        $this->createUser('alice');
        $this->loginWithToken('alice');
        $this->client->request('PATCH', '/api/me', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$this->token, 'CONTENT_TYPE' => 'application/merge-patch+json'], content: '{"marketingOptIn":true}');
        self::assertResponseStatusCodeSame(405);
    }
}

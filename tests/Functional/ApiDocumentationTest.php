<?php

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiDocumentationTest extends WebTestCase
{
    use FixturesTrait;
    use JsonApiTrait;

    private const array DOCUMENTATION = [
        '/api' => ['text/html', 'application/ld+json'],
        '/api/docs' => ['text/html', 'application/ld+json'],
        '/api/docs.jsonopenapi' => ['application/vnd.openapi+json'],
        '/api/docs.jsonld' => ['application/ld+json'],
        '/api/contexts/Me' => ['application/ld+json'],
    ];

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    /**
     * @return iterable<string, array{?list<string>}>
     */
    public static function notAdministrators(): iterable
    {
        yield 'anonymous' => [null];
        yield 'member' => [[]];
    }

    /**
     * @param list<string>|null $roles
     */
    #[DataProvider('notAdministrators')]
    public function testTheDocumentationDoesNotExistForOthers(?array $roles): void
    {
        if (null !== $roles) {
            $this->client->loginUser($this->createUser()->setRoles($roles));
        }

        foreach (self::DOCUMENTATION as $url => $types) {
            foreach ($types as $type) {
                $this->client->request('GET', $url, server: ['HTTP_ACCEPT' => $type]);
                self::assertResponseStatusCodeSame(404, "$url ($type)");
                $this->assertNoDocumentation("$url ($type)");
            }
        }
        // A browser on an unknown URL of the API
        $this->client->request('GET', '/api/nothing', server: ['HTTP_ACCEPT' => 'text/html']);
        self::assertResponseStatusCodeSame(404);
        $this->assertNoDocumentation('/api/nothing');

        // Nor any link to it
        $this->client->request('GET', '/about');
        self::assertSelectorNotExists('a[href="/api/docs"]');
        $this->client->request('GET', '/llms.txt');
        self::assertStringNotContainsString('/api/docs', (string) $this->client->getResponse()->getContent());
    }

    public function testAnAdministratorReadsIt(): void
    {
        $admin = $this->createUser()->setRoles(['ROLE_ADMIN']);
        $this->em()->flush();
        $this->client->loginUser($admin);

        foreach (self::DOCUMENTATION as $url => $types) {
            foreach ($types as $type) {
                $this->client->request('GET', $url, server: ['HTTP_ACCEPT' => $type]);
                self::assertResponseIsSuccessful("$url ($type)");
            }
        }
        $this->client->request('GET', '/api/docs', server: ['HTTP_ACCEPT' => 'text/html']);
        self::assertStringContainsString('swagger-data', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', '/about');
        self::assertSelectorExists('a[href="/api/docs"]');
    }

    private function assertNoDocumentation(string $message): void
    {
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('swagger-data', $content, $message);
        self::assertStringNotContainsString('"paths"', $content, $message);
    }
}

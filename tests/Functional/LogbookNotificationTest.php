<?php

namespace App\Tests\Functional;

use App\Entity\Deaddrop;
use App\Entity\User;
use App\Enum\DeaddropSource;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mime\Email;

final class LogbookNotificationTest extends WebTestCase
{
    use FixturesTrait;

    private const array FRAME = ['HTTP_TURBO_FRAME' => 'drawer'];

    public function testTheOwnerIsEmailedWhenSomeoneSignsTheLogbook(): void
    {
        $client = static::createClient();
        $owner = $this->createUser('owner', 'owner@example.test');
        $deaddrop = $this->createOwnedDeaddrop($owner);
        $client->loginUser($this->createUser('bob', 'bob@example.test'));

        $picture = tempnam(sys_get_temp_dir(), 'log').'.png';
        imagepng(imagecreatetruecolor(40, 30), $picture);
        $this->signLogbook($client, $deaddrop, ['report[type]' => 'dead', 'report[comment]' => 'The wall was repainted.'], $picture);

        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        self::assertEmailAddressContains($email, 'To', 'owner@example.test');
        self::assertEmailSubjectContains($email, '@bob reported your drop “Canal wall” as dead');
        self::assertEmailHtmlBodyContains($email, 'The wall was repainted.');
        self::assertEmailHtmlBodyContains($email, 'Dead');
        self::assertEmailHtmlBodyContains($email, '/d/'.$deaddrop->getId());
        self::assertEmailAttachmentCount($email, 1);
    }

    public function testANoteKeepsTheStatusInTheEmail(): void
    {
        $client = static::createClient();
        $deaddrop = $this->createOwnedDeaddrop($this->createUser('owner', 'owner@example.test'));
        $client->loginUser($this->createUser('bob', 'bob@example.test'));

        $this->signLogbook($client, $deaddrop, ['report[type]' => 'note', 'report[comment]' => 'Lovely spot.']);

        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        self::assertEmailSubjectContains($email, '@bob left a note on your drop “Canal wall”');
        self::assertEmailHtmlBodyContains($email, 'Working');
        self::assertEmailAttachmentCount($email, 0);
    }

    public function testNobodyIsEmailedForTheirOwnEntryOrAnImportedDrop(): void
    {
        $client = static::createClient();
        $owner = $this->createUser('owner', 'owner@example.test');
        $client->loginUser($owner);

        $this->signLogbook($client, $this->createOwnedDeaddrop($owner), ['report[type]' => 'found']);
        $this->signLogbook($client, $this->createDeaddrop(), ['report[type]' => 'found']);

        self::assertQueuedEmailCount(0);
    }

    private function createOwnedDeaddrop(User $owner): Deaddrop
    {
        $deaddrop = $this->createDeaddrop(name: 'Canal wall')->setSource(DeaddropSource::Local)->setAuthor($owner);
        $this->em()->flush();

        return $deaddrop;
    }

    /**
     * @param array<string, string> $values
     */
    private function signLogbook(KernelBrowser $client, Deaddrop $deaddrop, array $values, ?string $photo = null): void
    {
        $crawler = $client->request('GET', '/d/'.$deaddrop->getId().'/log', server: self::FRAME);
        $form = $crawler->selectButton('Post')->form($values);
        if (null !== $photo) {
            $form['report[photo]']->upload($photo);
        }
        $client->submit($form, serverParameters: self::FRAME);
        self::assertResponseRedirects('/d/'.$deaddrop->getId(), 303);
    }
}

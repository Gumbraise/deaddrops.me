<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AuthTest extends WebTestCase
{
    use FixturesTrait;

    public function testRegistrationCreatesTheAccountLogsInAndSendsAWelcomeEmail(): void
    {
        $client = static::createClient();
        $client->request('GET', '/register');
        self::assertResponseIsSuccessful();

        $client->submitForm('Create account', [
            'registration_form[username]' => 'bob',
            'registration_form[email]' => 'Bob@Example.test',
            'registration_form[plainPassword][first]' => self::PASSWORD,
            'registration_form[plainPassword][second]' => self::PASSWORD,
            'registration_form[agreeTerms]' => true,
            'registration_form[marketingOptIn]' => true,
        ]);

        self::assertResponseRedirects();
        $user = static::getContainer()->get(UserRepository::class)->findOneByEmail('bob@example.test');
        self::assertInstanceOf(User::class, $user);
        self::assertNotNull($user->getTermsAcceptedAt());
        self::assertTrue($user->isMarketingOptIn());
        self::assertNotSame(self::PASSWORD, $user->getPassword());

        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage();
        self::assertNotNull($email);
        self::assertEmailHeaderSame($email, 'Subject', 'Welcome to deaddrops.me');

        $client->followRedirect();
        self::assertSelectorTextContains('nav', 'bob');
    }

    public function testRegistrationRejectsWeakPasswordsAndDuplicates(): void
    {
        $client = static::createClient();
        $this->createUser('alice');

        $client->request('GET', '/register');
        $client->submitForm('Create account', [
            'registration_form[username]' => 'alice',
            'registration_form[email]' => 'other@example.test',
            'registration_form[plainPassword][first]' => 'short',
            'registration_form[plainPassword][second]' => 'short',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'This username is already taken.');
        self::assertSelectorTextContains('body', 'at least 10 characters');
    }

    public function testAnEmptyRegistrationFormShowsErrors(): void
    {
        $client = static::createClient();
        $client->request('GET', '/register');
        $client->submitForm('Create account');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorCount(4, '[data-slot=field-error]'); // username, email, password, terms
    }

    public function testLoginSendsANewLoginNotification(): void
    {
        $client = static::createClient();
        $this->createUser('alice');

        $client->request('GET', '/login');
        $client->submitForm('login-submit', ['email' => 'alice@example.test', 'password' => self::PASSWORD], serverParameters: [
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36',
        ]);

        self::assertResponseRedirects('/');
        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage();
        self::assertNotNull($email);
        self::assertEmailHeaderSame($email, 'Subject', 'New login to your deaddrops.me account');
        self::assertEmailHtmlBodyContains($email, 'Chrome');
        self::assertEmailHtmlBodyContains($email, 'Mac');
        self::assertEmailHtmlBodyContains($email, '127.0.0.1');

        $user = static::getContainer()->get(UserRepository::class)->findOneByEmail('alice@example.test');
        self::assertNotNull($user?->getLastLoginAt());
    }

    public function testLoginWithAWrongPasswordFails(): void
    {
        $client = static::createClient();
        $this->createUser('alice');

        $client->request('GET', '/login');
        $client->submitForm('login-submit', ['email' => 'alice@example.test', 'password' => 'nope']);
        $client->followRedirect();

        self::assertSelectorTextContains('[role=alert]', 'Invalid credentials');
        self::assertQueuedEmailCount(0);
    }

    public function testPasswordReset(): void
    {
        $client = static::createClient();
        $this->createUser('alice');

        $client->request('GET', '/reset-password');
        $client->submitForm('Send the reset link', ['reset_password_request_form[email]' => 'alice@example.test']);
        self::assertResponseRedirects('/reset-password/check-email');

        self::assertQueuedEmailCount(1);
        $email = self::getMailerMessage();
        self::assertNotNull($email);
        preg_match('#/reset-password/reset/([A-Za-z0-9]+)#', (string) $email->getHtmlBody(), $matches);
        self::assertNotEmpty($matches[1] ?? null);

        $client->request('GET', '/reset-password/reset/'.$matches[1]);
        self::assertResponseRedirects('/reset-password/reset');
        $client->followRedirect();

        $newPassword = 'another-long-passphrase-77';
        $client->submitForm('Change my password', [
            'change_password_form[plainPassword][first]' => $newPassword,
            'change_password_form[plainPassword][second]' => $newPassword,
        ]);
        self::assertResponseRedirects('/login');

        $client->followRedirect();
        $client->submitForm('login-submit', ['email' => 'alice@example.test', 'password' => $newPassword]);
        self::assertResponseRedirects('/');
    }

    public function testPasswordResetDoesNotRevealUnknownEmails(): void
    {
        $client = static::createClient();
        $client->request('GET', '/reset-password');
        $client->submitForm('Send the reset link', ['reset_password_request_form[email]' => 'nobody@example.test']);

        self::assertResponseRedirects('/reset-password/check-email');
        self::assertQueuedEmailCount(0);
    }

    public function testRegistrationRequiresTheTerms(): void
    {
        $client = static::createClient();
        $client->request('GET', '/register');
        $client->submitForm('Create account', [
            'registration_form[username]' => 'bob',
            'registration_form[email]' => 'bob@example.test',
            'registration_form[plainPassword][first]' => self::PASSWORD,
            'registration_form[plainPassword][second]' => self::PASSWORD,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form[method=post]', 'You must accept the terms of use and the privacy policy.');
        self::assertNull(static::getContainer()->get(UserRepository::class)->findOneByEmail('bob@example.test'));
    }

    public function testTheLegalPagesAreOnline(): void
    {
        $client = static::createClient();
        foreach (['/terms' => 'Terms of use', '/privacy' => 'Privacy policy'] as $url => $title) {
            $client->request('GET', $url);
            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('h1', $title);
            self::assertSelectorExists('footer a[href="'.$url.'"]');
        }
    }
}

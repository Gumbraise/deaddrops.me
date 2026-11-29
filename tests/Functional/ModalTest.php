<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ModalTest extends WebTestCase
{
    use FixturesTrait;

    private const array MODAL = ['HTTP_TURBO_FRAME' => 'modal'];
    private const array MODAL_FORM = ['HTTP_TURBO_FRAME' => 'modal', 'HTTP_ACCEPT' => 'text/vnd.turbo-stream.html, text/html, application/xhtml+xml'];

    public function testOpenedDirectlyTheLoginIsAModalOverTheMap(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('main[data-controller="deaddrop-map"]');
        self::assertSelectorExists('[data-controller="modal"][data-modal-open-value="true"] dialog turbo-frame#modal form');
        self::assertSelectorTextContains('turbo-frame#modal h2', 'Welcome back');
    }

    public function testLoadedInTheModalOnlyTheFrameIsRendered(): void
    {
        $client = static::createClient();
        foreach (['/login', '/register', '/reset-password'] as $uri) {
            $client->request('GET', $uri, server: self::MODAL);

            self::assertResponseIsSuccessful();
            self::assertStringStartsWith('<turbo-frame id="modal"', trim((string) $client->getResponse()->getContent()), $uri);
            self::assertSelectorNotExists('main');
        }
    }

    public function testLoggingInFromTheModalGoesBackToThePageUnderneath(): void
    {
        $client = static::createClient();
        $this->createUser('alice');

        $client->request('GET', '/login', server: self::MODAL);
        $client->submitForm('login-submit', [
            'email' => 'alice@example.test',
            'password' => self::PASSWORD,
            '_target_path' => '/d/42',
        ], serverParameters: self::MODAL_FORM);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/vnd.turbo-stream.html');
        self::assertSame('<turbo-stream action="redirect" url="http://localhost/d/42"></turbo-stream>', $client->getResponse()->getContent());
    }

    public function testAFailedLoginStaysInTheModal(): void
    {
        $client = static::createClient();
        $this->createUser('alice');

        $client->request('GET', '/login', server: self::MODAL);
        $client->submitForm('login-submit', ['email' => 'alice@example.test', 'password' => 'wrong'], serverParameters: self::MODAL_FORM);

        self::assertResponseRedirects('/login');
    }

    public function testRegisteringFromTheModalGoesBackToThePageUnderneath(): void
    {
        $client = static::createClient();
        $client->request('GET', '/register', server: self::MODAL);
        $client->submitForm('Create account', [
            'registration_form[username]' => 'bob',
            'registration_form[email]' => 'bob@example.test',
            'registration_form[plainPassword][first]' => self::PASSWORD,
            'registration_form[plainPassword][second]' => self::PASSWORD,
            'registration_form[agreeTerms]' => true,
            '_target_path' => '/d/7',
        ], serverParameters: self::MODAL_FORM);

        self::assertSame('<turbo-stream action="redirect" url="/d/7"></turbo-stream>', $client->getResponse()->getContent());
    }

    public function testTheTargetPathCannotLeaveTheSite(): void
    {
        $client = static::createClient();
        $client->request('GET', '/register', server: self::MODAL);
        $client->submitForm('Create account', [
            'registration_form[username]' => 'eve',
            'registration_form[email]' => 'eve@example.test',
            'registration_form[plainPassword][first]' => self::PASSWORD,
            'registration_form[plainPassword][second]' => self::PASSWORD,
            'registration_form[agreeTerms]' => true,
            '_target_path' => '//evil.example/phish',
        ], serverParameters: self::MODAL_FORM);

        self::assertSame('<turbo-stream action="redirect" url="/"></turbo-stream>', $client->getResponse()->getContent());
    }
}

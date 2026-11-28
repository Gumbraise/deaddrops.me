<?php

namespace App\Tests\Integration;

use ApiPlatform\Metadata\Post;
use App\Auth\Input\LoginInput;
use App\State\Auth\LoginProcessor;
use App\Tests\Functional\FixturesTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * Within one kernel: the test client empties the rate limiter cache between two requests.
 */
final class MobileLoginThrottleTest extends KernelTestCase
{
    use FixturesTrait;

    public function testFiveFailedLoginsLockTheAccountForThisIp(): void
    {
        self::bootKernel();
        $this->createUser('alice');
        static::getContainer()->get(RequestStack::class)->push(Request::create('/api/auth/login', 'POST', server: ['REMOTE_ADDR' => '10.0.0.1']));
        $processor = static::getContainer()->get(LoginProcessor::class);

        for ($i = 0; $i < 5; ++$i) {
            try {
                $processor->process($this->input('wrong password!'), new Post());
                self::fail('A wrong password must be refused.');
            } catch (UnauthorizedHttpException) {
            }
        }

        $this->expectException(TooManyRequestsHttpException::class);
        $processor->process($this->input(self::PASSWORD), new Post());
    }

    private function input(string $password): LoginInput
    {
        $input = new LoginInput();
        $input->username = 'alice';
        $input->password = $password;

        return $input;
    }
}

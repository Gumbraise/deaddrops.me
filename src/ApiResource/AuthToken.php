<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\Auth\Input\EmailInput;
use App\Auth\Input\LoginInput;
use App\Auth\Input\RegisterInput;
use App\Auth\Input\SocialLoginInput;
use App\State\Auth\ForgotPasswordProcessor;
use App\State\Auth\ForgotUsernameProcessor;
use App\State\Auth\LoginProcessor;
use App\State\Auth\LogoutProcessor;
use App\State\Auth\RegisterProcessor;
use App\State\Auth\SocialLoginProcessor;

/**
 * Sign-in for the mobile app. The token is sent back once: send it as "Authorization: Bearer <token>".
 */
#[ApiResource(
    shortName: 'Auth',
    operations: [
        new Post(
            uriTemplate: '/auth/register',
            description: 'Creates an account with an email, a username and a password.',
            input: RegisterInput::class,
            read: false,
            processor: RegisterProcessor::class,
        ),
        new Post(
            uriTemplate: '/auth/login',
            status: 200,
            description: 'Logs in with a username and a password.',
            input: LoginInput::class,
            read: false,
            processor: LoginProcessor::class,
        ),
        new Post(
            uriTemplate: '/auth/social',
            status: 200,
            description: 'Logs in or signs up with Apple, Google or Facebook.',
            input: SocialLoginInput::class,
            read: false,
            processor: SocialLoginProcessor::class,
        ),
        new Post(
            uriTemplate: '/auth/logout',
            status: 204,
            description: 'Revokes the token used for the request.',
            security: 'is_granted("ROLE_USER")',
            input: false,
            output: false,
            read: false,
            deserialize: false,
            processor: LogoutProcessor::class,
        ),
        new Post(
            uriTemplate: '/auth/forgot-password',
            status: 202,
            description: 'Emails a link to choose a new password, if an account uses this email.',
            input: EmailInput::class,
            output: false,
            read: false,
            processor: ForgotPasswordProcessor::class,
        ),
        new Post(
            uriTemplate: '/auth/forgot-username',
            status: 202,
            description: 'Emails the username, if an account uses this email.',
            input: EmailInput::class,
            output: false,
            read: false,
            processor: ForgotUsernameProcessor::class,
        ),
    ],
)]
final readonly class AuthToken
{
    public function __construct(
        #[ApiProperty(identifier: true, description: 'Send it as "Authorization: Bearer <token>". Shown only once.')]
        public string $token,
        public \DateTimeImmutable $expiresAt,
        #[ApiProperty(description: 'True when the account was just created.')]
        public bool $created,
        #[ApiProperty(readableLink: true)]
        public Me $user,
    ) {
    }
}

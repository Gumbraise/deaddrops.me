<?php

namespace App\Auth\Input;

use Symfony\Component\Validator\Constraints as Assert;

final class RegisterInput
{
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public string $email = '';

    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 32)]
    #[Assert\Regex(pattern: '/^[a-zA-Z0-9_.-]+$/', message: 'Use only letters, numbers, dots, dashes and underscores.')]
    public string $username = '';

    #[Assert\NotBlank(message: 'Please enter a password.')]
    #[Assert\Length(min: 10, max: 4096, minMessage: 'Your password should be at least {{ limit }} characters.')]
    #[Assert\PasswordStrength(minScore: Assert\PasswordStrength::STRENGTH_MEDIUM)]
    #[Assert\NotCompromisedPassword(skipOnError: true)]
    public string $password = '';

    #[Assert\IsTrue(message: 'You must accept the terms of use and the privacy policy.')]
    public bool $acceptTerms = false;

    public bool $marketingOptIn = false;

    /** The name of the device, to recognise the session later. */
    #[Assert\Length(max: 100)]
    public string $device = '';
}

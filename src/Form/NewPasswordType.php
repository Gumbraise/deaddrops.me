<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A password typed twice, with the same strength rules everywhere (registration, reset).
 *
 * @extends AbstractType<string>
 */
final class NewPasswordType extends AbstractType
{
    public function getParent(): string
    {
        return RepeatedType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'type' => PasswordType::class,
            'invalid_message' => 'The two passwords do not match.',
            'options' => [
                'attr' => ['autocomplete' => 'new-password'],
            ],
            'first_options' => [
                'label' => 'Password',
                'help' => 'At least 10 characters. Mixing words, numbers and symbols helps.',
                'constraints' => [
                    new Assert\NotBlank(message: 'Please enter a password.'),
                    new Assert\Length(min: 10, max: 4096, minMessage: 'Your password should be at least {{ limit }} characters.'),
                    new Assert\PasswordStrength(minScore: Assert\PasswordStrength::STRENGTH_MEDIUM),
                    new Assert\NotCompromisedPassword(skipOnError: true),
                ],
            ],
            'second_options' => [
                'label' => 'Repeat password',
            ],
        ]);
    }
}

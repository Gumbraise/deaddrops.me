<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractType<User>
 */
final class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('username', TextType::class, [
                'label' => 'Username',
                // An empty field gives '', not null: the validator reports it instead of a type error.
                'empty_data' => '',
                'help' => 'Public. Shown next to the drops and reports you add.',
                'attr' => ['autocomplete' => 'username', 'maxlength' => 32],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email',
                'empty_data' => '',
                'help' => 'Private. Used to log in and for security notifications.',
                'attr' => ['autocomplete' => 'email'],
            ])
            ->add('plainPassword', NewPasswordType::class, [
                'mapped' => false,
            ])
            ->add('agreeTerms', CheckboxType::class, [
                'mapped' => false,
                'label' => 'I accept the <a href="/terms" target="_blank" class="underline underline-offset-4">terms of use</a> and the <a href="/privacy" target="_blank" class="underline underline-offset-4">privacy policy</a>',
                'label_html' => true,
                'constraints' => [new Assert\IsTrue(message: 'You must accept the terms of use and the privacy policy.')],
            ])
            ->add('marketingOptIn', CheckboxType::class, [
                'label' => 'Send me news, tips and offers by email and notification',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}

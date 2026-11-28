<?php

namespace App\Form;

use App\ApiResource\ReportInput;
use App\Enum\LogType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Writes an entry in the logbook of a drop.
 *
 * @extends AbstractType<ReportInput>
 */
final class ReportType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', EnumType::class, [
                'class' => LogType::class,
                'choices' => LogType::writable(),
                'expanded' => true,
                'label' => 'What happened?',
                'choice_label' => static fn (LogType $type): string => $type->label(),
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'Message',
                'required' => false,
                'empty_data' => '',
                'attr' => ['maxlength' => 1000, 'rows' => 5, 'placeholder' => 'Tell the next hunters about your visit'],
            ])
            ->add('visitedOn', DateType::class, [
                'label' => 'Date of your visit',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['max' => (new \DateTimeImmutable())->format('Y-m-d'), 'min' => '2010-01-01'],
            ])
            ->add('photo', FileType::class, [
                'label' => 'Photo',
                'mapped' => false,
                'required' => false,
                'help' => 'Optional. Location data is removed. Do not show the exact spot.',
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'constraints' => [
                    new Assert\Image(
                        maxSize: '8M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        maxPixels: 40_000_000,
                        detectCorrupted: true,
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ReportInput::class,
        ]);
    }
}

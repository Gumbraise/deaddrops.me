<?php

namespace App\Form;

use App\ApiResource\ReportInput;
use App\Enum\DeaddropStatus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<ReportInput>
 */
final class ReportType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('status', EnumType::class, [
                'class' => DeaddropStatus::class,
                'label' => 'Status',
                'placeholder' => 'How is it?',
                'choice_label' => static fn (DeaddropStatus $status): string => match ($status) {
                    DeaddropStatus::Working => 'It works',
                    DeaddropStatus::Unconfirmed => 'Could not find it / not sure',
                    DeaddropStatus::Dead => 'Broken, stolen or gone',
                },
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'Comment',
                'required' => false,
                'attr' => ['maxlength' => 1000, 'rows' => 2, 'placeholder' => 'Optional'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ReportInput::class,
        ]);
    }
}

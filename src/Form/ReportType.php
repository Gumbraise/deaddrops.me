<?php

namespace App\Form;

use App\ApiResource\ReportInput;
use App\Enum\LogType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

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
                'attr' => ['maxlength' => 1000, 'rows' => 3, 'placeholder' => 'Tell the next hunters about your visit'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ReportInput::class,
        ]);
    }
}

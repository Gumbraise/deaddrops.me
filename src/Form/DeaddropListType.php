<?php

namespace App\Form;

use App\Entity\DeaddropList;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The name of a list, to create or rename it.
 */
final class DeaddropListType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('name', TextType::class, [
            'label' => 'Name',
            'attr' => ['maxlength' => DeaddropList::NAME_MAX_LENGTH, 'placeholder' => 'Weekend in Berlin', 'autocomplete' => 'off'],
            'constraints' => [new Assert\NotBlank(normalizer: 'trim'), new Assert\Length(max: DeaddropList::NAME_MAX_LENGTH)],
        ]);
    }
}

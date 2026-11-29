<?php

namespace App\Form;

use App\Entity\DeaddropList;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Where to add drops: one of the lists of the member, or a new one.
 */
final class AddToListType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('list', ChoiceType::class, [
                'label' => 'List',
                'required' => false,
                'expanded' => true,
                'choices' => $options['lists'],
                'choice_value' => static fn (?DeaddropList $list): string => (string) $list?->getId(),
                'choice_label' => static fn (DeaddropList $list): string => $list->getName(),
            ])
            ->add('newName', TextType::class, [
                'label' => [] === $options['lists'] ? 'Name of the new list' : 'Or a new list',
                'required' => false,
                'empty_data' => '',
                'attr' => ['maxlength' => DeaddropList::NAME_MAX_LENGTH, 'placeholder' => 'Name of the new list', 'autocomplete' => 'off'],
                'constraints' => [new Assert\Length(max: DeaddropList::NAME_MAX_LENGTH)],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setRequired('lists')
            ->setAllowedTypes('lists', 'array')
            ->setDefault('constraints', [
                new Assert\Callback(static function (mixed $data, ExecutionContextInterface $context): void {
                    if (null === ($data['list'] ?? null) && '' === trim((string) ($data['newName'] ?? ''))) {
                        $context->buildViolation('Pick a list or name a new one.')->addViolation();
                    }
                }),
            ]);
    }
}

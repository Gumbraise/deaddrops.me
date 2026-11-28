<?php

namespace App\Form;

use App\Deaddrop\NewDeaddrop;
use App\Enum\DropType;
use App\Enum\ImageKind;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\CountryType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @extends AbstractType<NewDeaddrop>
 */
final class DeaddropType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Name',
                'attr' => ['maxlength' => 120, 'placeholder' => 'e.g. Under the old bridge'],
            ])
            ->add('type', EnumType::class, [
                'class' => DropType::class,
                'label' => 'Type',
                'choice_label' => static fn (DropType $type): string => $type->label(),
            ])
            ->add('sizeMb', NumberType::class, [
                'label' => 'Capacity (GB)',
                'required' => false,
                'scale' => 2,
                'html5' => true,
                'attr' => ['min' => 0, 'step' => 'any', 'placeholder' => '16'],
            ])
            ->add('latitude', NumberType::class, [
                'label' => 'Latitude',
                'scale' => 7,
                'html5' => true,
                'attr' => ['step' => 'any', 'data-pick' => 'latitude', 'placeholder' => 'Click on the map'],
            ])
            ->add('longitude', NumberType::class, [
                'label' => 'Longitude',
                'scale' => 7,
                'html5' => true,
                'attr' => ['step' => 'any', 'data-pick' => 'longitude', 'placeholder' => 'Click on the map'],
            ])
            ->add('address', TextType::class, [
                'label' => 'Address',
                'required' => false,
                'attr' => ['maxlength' => 255, 'placeholder' => 'Street, city'],
            ])
            ->add('countryCode', CountryType::class, [
                'label' => 'Country',
                'required' => false,
                'placeholder' => 'Select a country',
            ])
            ->add('about', TextareaType::class, [
                'label' => 'How to find it',
                'required' => false,
                'attr' => ['maxlength' => 2000, 'rows' => 4, 'placeholder' => 'Hints, what is on it, anything useful...'],
            ]);

        foreach (ImageKind::cases() as $kind) {
            $builder->add('picture_'.$kind->value, FileType::class, [
                'label' => $kind->label().' picture',
                'mapped' => false,
                'required' => false,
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

        // Users think in gigabytes, drops are stored in megabytes.
        $builder->get('sizeMb')->addModelTransformer(new CallbackTransformer(
            static fn (?int $mb): ?float => null === $mb ? null : round($mb / 1024, 2),
            static fn (int|float|null $gb): ?int => null === $gb ? null : (int) round($gb * 1024),
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => NewDeaddrop::class,
        ]);
    }
}

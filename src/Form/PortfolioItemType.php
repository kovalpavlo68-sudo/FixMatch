<?php

namespace App\Form;

use App\Entity\PortfolioItem;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class PortfolioItemType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Nazwa realizacji',
                'attr' => ['class' => 'form-control'],
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 200)],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Opis realizacji',
                'attr' => ['class' => 'form-control', 'rows' => 4],
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 2000)],
            ])
            ->add('photo', FileType::class, [
                'label' => 'Zdjęcie (JPG, PNG lub WebP, maks. 5 MB)',
                'mapped' => false,
                'attr' => ['class' => 'form-control', 'accept' => 'image/jpeg,image/png,image/webp'],
                'constraints' => [
                    new Assert\NotNull(message: 'Dodaj zdjęcie realizacji.'),
                    new Assert\Image(
                        maxSize: '5M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Wybierz zdjęcie w formacie JPG, PNG lub WebP.',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => PortfolioItem::class]);
    }
}

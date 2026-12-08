<?php

namespace App\Form;

use App\Form\Model\RegistrationData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class RegistrationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Imię',
                'attr' => ['class' => 'form-control', 'autocomplete' => 'given-name'],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Nazwisko',
                'attr' => ['class' => 'form-control', 'autocomplete' => 'family-name'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adres e-mail',
                'attr' => ['class' => 'form-control', 'autocomplete' => 'email'],
            ])
            ->add('accountType', ChoiceType::class, [
                'label' => 'Jak chcesz korzystać z FixMatch?',
                'choices' => [
                    'Szukam fachowca (zleceniodawca)' => 'client',
                    'Oferuję swoje usługi (zleceniobiorca)' => 'contractor',
                ],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('displayName', TextType::class, [
                'label' => 'Nazwa fachowca lub firmy',
                'required' => false,
                'empty_data' => '',
                'attr' => ['class' => 'form-control', 'autocomplete' => 'organization'],
                'help' => 'Wymagane dla konta zleceniobiorcy.',
            ])
            ->add('city', TextType::class, [
                'label' => 'Miasto działania',
                'required' => false,
                'empty_data' => '',
                'attr' => ['class' => 'form-control', 'autocomplete' => 'address-level2'],
                'help' => 'Wymagane dla konta zleceniobiorcy.',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Opis usług',
                'required' => false,
                'empty_data' => '',
                'attr' => ['class' => 'form-control', 'rows' => 3],
            ])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'invalid_message' => 'Hasła muszą być identyczne.',
                'first_options' => [
                    'label' => 'Hasło (co najmniej 8 znaków)',
                    'attr' => ['class' => 'form-control', 'autocomplete' => 'new-password'],
                    'constraints' => [new Assert\NotBlank(), new Assert\Length(min: 8, max: 4096)],
                ],
                'second_options' => [
                    'label' => 'Powtórz hasło',
                    'attr' => ['class' => 'form-control', 'autocomplete' => 'new-password'],
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => RegistrationData::class]);
    }
}

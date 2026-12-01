<?php

namespace App\Form;

use App\Entity\Bid;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class BidType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('proposedPrice', MoneyType::class, [
                'label' => 'Twoja cena',
                'currency' => 'PLN',
                'divisor' => 1,
                'attr' => ['class' => 'form-control'],
                'constraints' => [new Assert\Positive()],
            ])
            ->add('proposedDate', DateType::class, [
                'label' => 'Możliwy termin rozpoczęcia',
                'required' => false,
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Wiadomość do klienta',
                'attr' => ['class' => 'form-control', 'rows' => 4],
                'constraints' => [new Assert\NotBlank(), new Assert\Length(min: 10)],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Bid::class]);
    }
}

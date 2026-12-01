<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\JobRequest;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class JobRequestType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Tytuł zlecenia',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Np. Wymiana paneli w salonie'],
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 200)],
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'label' => 'Kategoria',
                'placeholder' => 'Wybierz kategorię',
                'attr' => ['class' => 'form-select'],
                'query_builder' => static fn ($repository) => $repository->createQueryBuilder('c')->where('c.active = true')->orderBy('c.name'),
                'constraints' => [new Assert\NotNull()],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Opisz, czego potrzebujesz',
                'attr' => ['class' => 'form-control', 'rows' => 5, 'placeholder' => 'Podaj szczegóły, zakres prac i ważne informacje…'],
                'constraints' => [new Assert\NotBlank(), new Assert\Length(min: 20)],
            ])
            ->add('budgetMin', MoneyType::class, ['label' => 'Budżet od', 'required' => false, 'currency' => 'PLN', 'divisor' => 1, 'attr' => ['class' => 'form-control'], 'constraints' => [new Assert\PositiveOrZero()]])
            ->add('budgetMax', MoneyType::class, ['label' => 'Budżet do', 'required' => false, 'currency' => 'PLN', 'divisor' => 1, 'attr' => ['class' => 'form-control'], 'constraints' => [new Assert\PositiveOrZero()]])
            ->add('negotiable', CheckboxType::class, ['label' => 'Cena do uzgodnienia', 'required' => false, 'attr' => ['class' => 'form-check-input']])
            ->add('locationCity', TextType::class, ['label' => 'Miejscowość', 'required' => false, 'attr' => ['class' => 'form-control']])
            ->add('serviceMode', ChoiceType::class, [
                'label' => 'Forma realizacji',
                'attr' => ['class' => 'form-select'],
                'choices' => ['Na miejscu' => 'local', 'Zdalnie' => 'remote'],
            ])
            ->add('urgency', ChoiceType::class, [
                'label' => 'Kiedy potrzebujesz pomocy?',
                'attr' => ['class' => 'form-select'],
                'choices' => ['Jak najszybciej' => 'urgent', 'W ciągu 2 tygodni' => 'soon', 'Termin elastyczny' => 'flexible'],
            ])
            ->add('preferredDeadline', DateType::class, [
                'label' => 'Preferowany termin',
                'required' => false,
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['class' => 'form-control'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => JobRequest::class]);
    }
}

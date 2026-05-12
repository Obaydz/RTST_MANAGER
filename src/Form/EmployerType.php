<?php

namespace App\Form;

use App\Entity\Employer;
use App\Entity\Restaurant;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EmployerType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isNew = !$options['data'] || !$options['data']->getId();

        $builder
            ->add('firstName')
            ->add('lastName')
            ->add('email', EmailType::class, [
                'mapped' => false,
                'required' => $isNew,
            ])
            ->add('plainPassword', PasswordType::class, [
                'mapped' => false,
                'required' => $isNew,
            ])
            ->add('role', ChoiceType::class, [
                'choices'  => [
                    'Cashier' => 'Cashier',
                    'Chef' => 'Chef',
                    'Manager' => 'Manager',
                ],
            ])
            ->add('salary');

        if (!$options['is_manager']) {
            $builder->add('restaurant', EntityType::class, [
                'class' => Restaurant::class,
                'choice_label' => 'name',
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Employer::class,
            'is_manager' => false,
        ]);
    }
}

<?php

namespace App\Form;

use App\Entity\Restaurant;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Length;

class RestaurantType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'constraints' => [
                    new NotBlank(message: 'Please enter a restaurant name.'),
                    new Length(max: 50),
                ],
            ])
            ->add('adress', TextType::class, [
                'constraints' => [
                    new NotBlank(message: 'Please enter an address.'),
                    new Length(max: 100),
                ],
            ])
            ->add('phone', TextType::class, [
                'constraints' => [
                    new NotBlank(message: 'Please enter a phone number.'),
                    new Length(max: 30),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Restaurant::class,
        ]);
    }
}

<?php

namespace App\Form;

use App\Entity\Menu;
use App\Entity\Restaurant;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Length;

class MenuType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'constraints' => [
                    new NotBlank(message: 'Please enter a menu name.'),
                    new Length(max: 50),
                ],
            ]);
            
        if (!$options['is_manager']) {
            $builder->add('restaurant', EntityType::class, [
                'class'        => Restaurant::class,
                'choice_label' => 'name',
                'placeholder'  => '— Select a restaurant —',
                'constraints'  => [
                    new NotBlank(message: 'Please select a restaurant.'),
                ],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Menu::class,
            'is_manager' => false,
        ]);
    }
}

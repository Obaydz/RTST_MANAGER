<?php

namespace App\Form;

use App\Entity\Menu;
use App\Entity\MenuItem;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Positive;

class MenuItemType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'constraints' => [
                    new NotBlank(message: 'Please enter an item name.'),
                    new Length(max: 30),
                ],
            ])
            ->add('price', IntegerType::class, [
                'constraints' => [
                    new NotBlank(message: 'Please enter a price.'),
                    new Positive(message: 'Price must be a positive number.'),
                ],
            ])
            ->add('description', TextareaType::class, [
                'constraints' => [
                    new NotBlank(message: 'Please enter a description.'),
                ],
                'attr' => ['rows' => 3],
            ]);

        $restaurant = $options['restaurant'];

        $menuOptions = [
            'class'        => Menu::class,
            'choice_label' => fn(Menu $menu) => $menu->getRestaurant()->getName() . ' › ' . $menu->getName(),
            'placeholder'  => '— Select a menu —',
            'constraints'  => [
                new NotBlank(message: 'Please select a menu.'),
            ],
        ];

        if ($restaurant) {
            $menuOptions['query_builder'] = function (\Doctrine\ORM\EntityRepository $er) use ($restaurant) {
                return $er->createQueryBuilder('m')
                    ->where('m.restaurant = :restaurant')
                    ->setParameter('restaurant', $restaurant);
            };
        }

        $builder->add('menu', EntityType::class, $menuOptions);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => MenuItem::class,
            'restaurant' => null,
        ]);
    }
}

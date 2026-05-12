<?php

namespace App\Form;

use App\Entity\Restaurant;
use App\Entity\StockItem;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class StockItemType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name')
            ->add('unit')
            ->add('quantity')
            ->add('lowThreshold')
        ;
        if ($options['is_admin']) {
            $builder->add('restaurant', EntityType::class, [
                'class' => Restaurant::class,
                'choice_label' => 'name',
                'placeholder' => 'Select a restaurant',
                'label_attr' => ['class' => 'font-weight-bold'],
                'attr' => ['class' => 'form-control'],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => StockItem::class,
            'is_admin' => false,
        ]);
    }
}

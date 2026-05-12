<?php

namespace App\Form;

use App\Entity\Employer;
use App\Entity\Task;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TaskType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', null, ['attr' => ['class' => 'form-control', 'placeholder' => 'Task title']])
            ->add('description', null, ['attr' => ['class' => 'form-control', 'rows' => 3]])
            ->add('status', ChoiceType::class, [
                'choices'  => [
                    'Pending' => 'pending',
                    'Completed' => 'completed',
                ],
                'attr' => ['class' => 'form-control']
            ]);

        $restaurant = $options['restaurant'];

        $employerOptions = [
            'class' => Employer::class,
            'choice_label' => function (Employer $employer) {
                return $employer->getFirstName() . ' ' . $employer->getLastName();
            },
            'attr' => ['class' => 'form-control']
        ];

        if ($restaurant) {
            $employerOptions['query_builder'] = function (\Doctrine\ORM\EntityRepository $er) use ($restaurant) {
                return $er->createQueryBuilder('e')
                    ->where('e.restaurant = :restaurant')
                    ->setParameter('restaurant', $restaurant);
            };
        }

        $builder->add('employer', EntityType::class, $employerOptions);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Task::class,
            'restaurant' => null,
        ]);
    }
}

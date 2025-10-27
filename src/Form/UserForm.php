<?php

namespace App\Form;

use App\Entity\Role;
use App\Entity\Subject;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UserForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email')
            ->add('password')
            ->add('userName')
            ->add('userLastName')
            ->add('phone')
            ->add('subjct', EntityType::class, [
                'class' => Subject::class,
                'choice_label' => 'subjectLabel',
                'expanded' => true,
                'multiple' => true,
            ])
            ->add('roll', EntityType::class, [
                'class' => Role::class,
                'choice_label' => 'roleLabel',
                'expanded' => true,
                'multiple' => true,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}

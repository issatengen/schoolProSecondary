<?php

namespace App\Form;

use App\Entity\Role;
use App\Entity\Subject;
use App\Entity\User;
use App\Entity\Language;
use App\Entity\School;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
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
            ->add('language', EntityType::class, [
                'class' => Language::class,
                'choice_label' => 'label',
                'required' => True,
            ])
            ->add('subjct', EntityType::class, [
                'class' => Subject::class,
                'choice_label' => 'subjectLabel',
                'expanded' => true,
                'multiple' => true,
                'query_builder' => function(EntityRepository $entityRepository){
                    return $entityRepository->createQueryBuilder('s')
                        ->orderBy('s.subjectLabel', 'ASC');
                },
            ])
            ->add('roll', EntityType::class, [
                'class' => Role::class,
                'choice_label' => 'roleLabel',
                'expanded' => true,
                'multiple' => true,
            ])
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'Active' => 'A',
                    'Not active' => 'NA',
                    'Suspended' => 'S',
                ],
                // The key setting to render as radio buttons:
                'expanded' => true,
                'multiple' => false, // Ensure only one can be selected
                'label' => 'Status',
            ])
            ->add('language', EntityType::class, [
                'class' => Language::class,
                'choice_label' => 'label',
                'required' => True,
            ])
            ->add('school', EntityType::class, [
                'class' => School::class,
                'choice_label' => 'name',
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

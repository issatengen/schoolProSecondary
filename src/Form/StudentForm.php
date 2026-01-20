<?php

namespace App\Form;

use App\Entity\Classe;
use App\Entity\Student;
use App\Entity\User;
use App\Entity\Speciality;
use App\Entity\Language;
use App\Entity\Registration;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class StudentForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('studentName')
            ->add('matricule')
            ->add('studentLastName')
            ->add('dateOfBirth')
            ->add('sex', ChoiceType::class, [
                'choices'  => ['Male' => 'M', 'Female' => 'F'],
                'expanded' => true,
                'multiple' => false,
            ])
            ->add('address')
            ->add('parentPhone')
            ->add('parentEmail')
//            ->add('classe', EntityType::class, [
//                'class' => Classe::class,
//                'choice_label' => 'classLabel',
//            ])
//            ->add('user', EntityType::class, [
//                'class' => User::class,
//                'choice_label' => 'userName',
//            ])
            ->add('speciality', EntityType::class, [
                'class' => Speciality::class,
                'choice_label' => 'specialityLabel',
                'required' => True,
                'attr' => [
                    'list' => 'specialities',
                ],
            ])
            ->add('language', EntityType::class, [
                'class' => Language::class,
                'choice_label' => 'label',
                'required' => True,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Student::class,
        ]);
    }
}

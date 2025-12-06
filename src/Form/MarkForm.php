<?php

namespace App\Form;

use App\Entity\Credit;
use App\Entity\Mark;
use App\Entity\Sequence;
use App\Entity\Student;
use App\Entity\Subject; 
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MarkForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('value')
            ->add('subject', EntityType::class, [
                'class' => Subject::class,
                'choice_label' => 'subjectLabel',
            ])
            ->add('sequence', EntityType::class, [
                'class' => Sequence::class,
                'choice_label' => 'sequenceLabel',
            ])
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'userName',
            ])
            ->add('credit', EntityType::class, [
                'class' => Credit::class,
                'choice_label' => 'value',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Mark::class,
        ]);
    }
}

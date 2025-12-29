<?php

namespace App\Form;

use App\Entity\Credit;
use App\Entity\Mark;
use App\Entity\Sequence;
use App\Entity\Student;
use App\Entity\Subject; 
use App\Entity\User;
use App\Entity\EvaluatedCompetence;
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
//            ->add('evaluated_competence', EntityType::class, [
//                'class' => EvaluatedCompetence::class,
//                'choice_label' => 'code',
//            ])
            ->add('subject', EntityType::class, [
                'class' => Subject::class,
                'choice_label' => 'subjectLabel',
            ])
            ->add('sequence', EntityType::class, [
                'class' => Sequence::class,
                'choice_label' => 'sequenceLabel',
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

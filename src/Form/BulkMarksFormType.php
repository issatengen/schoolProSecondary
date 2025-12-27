<?php

namespace App\Form;

use App\Entity\Credit;
use App\Entity\Sequence;
use App\Entity\Subject;
use App\Entity\User;
use App\Entity\EvaluatedCompetence;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BulkMarksFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('sequence', EntityType::class, [
                'class' => Sequence::class,
                'choice_label' => 'sequenceLabel',
                'required' => true,
            ])
            ->add('subject', EntityType::class, [
                'class' => Subject::class,
                'choice_label' => 'subjectLabel',
                'required' => true,
            ])
            ->add('credit', EntityType::class, [
                'class' => Credit::class,
                'choice_label' => 'value',
                'required' => true,
            ]);
            
        $builder->add('evaluated_competence', EntityType::class, [
            'class' => EvaluatedCompetence::class,
            'choice_label' => 'code',
            'required' => false,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // No data class since this is a custom form
        ]);
    }
}
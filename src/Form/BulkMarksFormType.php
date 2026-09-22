<?php

namespace App\Form;

use App\Entity\Sequence;
use App\Entity\Subject;
use App\Entity\User;
use App\Entity\EvaluatedCompetence;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use App\Repository\SubjectRepository;
use App\Repository\SequenceRepository;

class BulkMarksFormType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options,
    ): void
    {
        $user = $options['user'] ?? null;
        $showAll = $options['show_all_subjects'] ?? false;
        $schoolYearLabel = $options['schoolYearLabel'] ?? null;
        $builder
            ->add('sequence', EntityType::class, [
                'class' => Sequence::class,
                'choice_label' => 'sequenceLabel',
                'required' => true,
                'query_builder' => function (SequenceRepository $er) use ($schoolYearLabel) {
                    return $er->createQueryBuilder('seq')
                        ->join('seq.term', 't')
                        ->join('t.schoolYear', 'sy')
                        ->where('seq.status = :status')
                        ->andWhere('sy.schoolYearLabel = :schoolYear')
                        ->setParameter('status', '1')
                        ->setParameter('schoolYear', $schoolYearLabel)
                        ->orderBy('seq.sequenceLabel', 'ASC');
                }
            ])
            ->add('subject', EntityType::class, [
                'class' => Subject::class,
                'choice_label' => 'subjectLabel',
                'required' => false,
                'placeholder' => '-- Choisir une matière --',  // ✅ Ajoute une option vide
                'query_builder' => function (SubjectRepository $er) use ($user, $showAll) {
                    $qb = $er->createQueryBuilder('s');
                    if ($showAll || $user === null) {
                        return $qb->orderBy('s.subjectLabel', 'ASC');
                    }
                    return $qb->join('s.user', 'u')
                        ->andWhere('u.id = :uid')
                        ->setParameter('uid', $user->getId())
                        ->orderBy('s.subjectLabel', 'ASC');
                } 
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'schoolYearLabel' => null,
            'user' => null,
            'show_all_subjects' => false,
        ]);
        $resolver->setAllowedTypes('user', ['null', '\\App\\Entity\\User']);
        $resolver->setAllowedTypes('show_all_subjects', 'bool');
    }
}
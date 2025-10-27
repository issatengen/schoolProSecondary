<?php

namespace App\Controller;

use App\Entity\Student;
use App\Entity\Subject;
use App\Entity\Sequence;
use App\Entity\Mark;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ReportCartController extends AbstractController
{
    #[Route('/report/cart/{id}', name: 'app_report_cart', methods: ['GET'])]
    public function index(Student $id, EntityManagerInterface $entityManager): Response
    {
        $marksData = [];
        $subjects = $entityManager->getRepository(Subject::class)->findAll();
        foreach($subjects as $subject){
            $markSQC1 = $entityManager->getRepository(Mark::class)->findOneBy([
                'subject' => $subject,
                'student' => $id,
                'sequence' => $entityManager->getRepository(Sequence::class)->findOneBy([
                    'sequenceCode' => 'SQC1'
                ])
            ]);
            $markSQC2 = $entityManager->getRepository(Mark::class)->findOneBy([
                'subject' => $subject,
                'student' => $id,
                'sequence' => $entityManager->getRepository(Sequence::class)->findOneBy([
                    'sequenceCode' => 'SQC2'
                ])
            ]);
            $student = $entityManager->getRepository(Student::class)->find($id);
            $classe = $student->getClasse();

            // Nombre total d'élèves dans la classe
            $totalStudents = $entityManager->getRepository(Student::class)->count([
                'classe' => $classe
            ]);

            // Optionnel : Nombre de filles et garçons
//            $maleStudents = $entityManager->getRepository(Student::class)->count([
//                'classe' => $classe,
//                'sex' => 'Masculin' // ou la valeur que vous utilisez
//            ]);

//            $femaleStudents = $entityManager->getRepository(Student::class)->count([
//                'classe' => $classe,
//                'sex' => 'Féminin' // ou la valeur que vous utilisez
//            ]);
            $appreciation = array(
                'acquired' => 'A',
                'acquiring' => 'ECA',
                'notAcquired' => 'NA'
            );
            $code = array(
                'insufficient' => 'Insuffisant',
                'passable' => 'Passable',
                'assezBien' => 'Assez-bien',
                'bien' => 'Bien',
                'excellent' => 'Excellent'
            );
            $marksData[] = [
                'subject' => $subject,
                'markSQC1' => $markSQC1,
                'markSQC2' => $markSQC2,
                'appreciation' => $appreciation,
                'code' => $code
            ];
        }

        // Récupérer l'élève avec toutes ses notes et les relations
        $studentWithMarks = $entityManager->getRepository(Student::class)
            ->find($student->getId());

        $passedSubjects = 0;
        $totalValidSubjects = 0;
        $subjectDetails = [];

        // Parcourir toutes les notes de l'élève
        foreach ($studentWithMarks->getMarks() as $mark) {
            $subject = $mark->getSubject();
            $sequence = $mark->getSequence();
            $subjectId = $subject->getId();

            // Initialiser la structure pour cette matière
            if (!isset($subjectDetails[$subjectId])) {
                $subjectDetails[$subjectId] = [
                    'nom' => $subject->getSubjectLabel(),
                    'coefficient' => $subject->getCoefficient(),
                    'notes' => [
                        'SQC1' => null,
                        'SQC2' => null
                    ]
                ];
            }

            // Stocker la note selon la séquence
            $subjectDetails[$subjectId]['notes'][$sequence->getSequenceCode()] = $mark->getValue();
        }

        // Calculer le taux de réussite
        foreach ($subjectDetails as $subjectId => $subjectData) {
            $noteSeq1 = $subjectData['notes']['SQC1'];
            $noteSeq2 = $subjectData['notes']['SQC2'];

            // Vérifier si la matière a au moins une note
            if ($noteSeq1 !== null || $noteSeq2 !== null) {
                $totalValidSubjects++;

                // Calcul de la moyenne (si une note est manquante, on prend l'autre)
                $noteSeq1 = $noteSeq1 ?? 0;
                $noteSeq2 = $noteSeq2 ?? 0;
                $moyenne = ($noteSeq1 + $noteSeq2) / 2;

                if ($moyenne >= 10) {
                    $passedSubjects++;
                }
            }
        }

        $successRate = $totalValidSubjects > 0 ? ($passedSubjects / $totalValidSubjects) * 100 : 0;

        // --- Compute class averages and determine rank ---
        $classStudents = $entityManager->getRepository(Student::class)->findBy([
            'classe' => $classe
        ]);

        $studentAverages = [];

        foreach ($classStudents as $clsStudent) {
            // collect marks per subject for this student
            $marks = $entityManager->getRepository(Mark::class)->findBy([
                'student' => $clsStudent
            ]);

            // aggregate by subject
            $subjectsAgg = [];
            foreach ($marks as $m) {
                $sId = $m->getSubject()->getId();
                if (!isset($subjectsAgg[$sId])) {
                    $subjectsAgg[$sId] = [
                        'coef' => $m->getSubject()->getCoefficient(),
                        's1' => null,
                        's2' => null
                    ];
                }
                $seq = $m->getSequence()->getSequenceCode();
                if ($seq === 'SQC1') {
                    $subjectsAgg[$sId]['s1'] = $m->getValue();
                } elseif ($seq === 'SQC2') {
                    $subjectsAgg[$sId]['s2'] = $m->getValue();
                }
            }

            // compute weighted average across subjects (only where at least one seq present)
            $weightedSum = 0;
            $totalCoef = 0;
            foreach ($subjectsAgg as $sub) {
                if ($sub['s1'] !== null || $sub['s2'] !== null) {
                    $v1 = $sub['s1'] ?? 0;
                    $v2 = $sub['s2'] ?? 0;
                    $avg = ($v1 + $v2) / 2;
                    $weightedSum += $avg * $sub['coef'];
                    $totalCoef += $sub['coef'];
                }
            }

            $finalAvg = $totalCoef > 0 ? ($weightedSum / $totalCoef) : 0;
            $studentAverages[$clsStudent->getId()] = $finalAvg;
        }

        // sort averages desc to compute rank
        arsort($studentAverages);

        // determine rank of requested student
        $rank = null;
        $pos = 0;
        foreach ($studentAverages as $stuId => $avg) {
            $pos++;
            if ($stuId === $studentWithMarks->getId()) {
                $rank = $pos;
                break;
            }
        }

        return $this->render('report_cart/index.html.twig', [
            'student' => $id,
            'marksData' => $marksData,
            'totalStudents' => $totalStudents,
            'successRate' => $successRate,
            'passedSubjects' => $passedSubjects,
            'totalSubjects' => $totalValidSubjects,
            'classRank' => $rank,
            'classSize' => count($classStudents),
        ]);
    }
}

<?php

namespace App\Controller;

use App\Entity\Classe;
use App\Entity\Student;
use App\Entity\Subject;
use App\Entity\Sequence;
use App\Entity\Mark;
use App\Entity\Coefficient;
use App\Entity\Term;
use App\Entity\EvaluatedCompetence;
use App\Entity\SchoolYear;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ReportCartController extends AbstractController
{

//    #[Route('/report/cart/{id}', name: 'app_report_cart', methods: ['GET'])]
//    public function index(Student $id, EntityManagerInterface $entityManager): Response
//    {
//        if($this->getUser() == null){
//            return $this->redirectToRoute('app_login');
//        }
//
//        // Par défaut, on affiche le PREMIER trimestre
//        $firstTerm = $entityManager->getRepository(Term::class)->findOneBy([], ['id' => 'ASC']);
//        return $this->redirectToRoute('app_report_cart_term', [
//            'studentId' => $id->getId(),
//            'termId' => $firstTerm ? $firstTerm->getId() : 1
//        ]);
//    }

    #[Route('/report/cart/{studentId}/term/{termId}', name: 'app_report_cart_term', methods: ['GET'])]
    public function studentTermReport(int $studentId, int $termId, EntityManagerInterface $entityManager): Response
    {
        if ($this->getUser() == null) {
            return $this->redirectToRoute('app_login');
        }

        // Get student and term
        $student = $entityManager->getRepository(Student::class)->find($studentId);
        $term = $entityManager->getRepository(Term::class)->find($termId);

        if (!$student || !$term) {
            throw $this->createNotFoundException('Student or Term not found');
        }

        // Get all sequences for this term
        $sequences = $entityManager->getRepository(Sequence::class)->findBy([
            'term' => $term
        ], ['sequenceCode' => 'ASC']); // Tri par code de séquence

        // Determine which sequence codes correspond to this term
        $sequenceCodes = [];
        foreach ($sequences as $sequence) {
            $sequenceCodes[] = $sequence->getSequenceCode();
            $schoolYear = $sequence->getSchoolYear();
        }

        // Get all subjects
        $subjects = $entityManager->getRepository(Subject::class)->findAll();

        $marksData = [];
        $studentRegistrations = $student->getRegistrations()->toArray();
        foreach ($subjects as $subject) {
            // Get marks only for sequences in this term
            if (empty($studentRegistrations)) {
                $subjectMarks = [];
            } else {
                $subjectMarks = $entityManager->getRepository(Mark::class)->findBy([
                    'subject' => $subject,
                    'registration' => $studentRegistrations,
                    'sequence' => $sequences
                ]);
            }

            // Build mark data by sequence code
            $marksBySequence = [];
            foreach ($subjectMarks as $mark) {
                $marksBySequence[$mark->getSequence()->getSequenceCode()] = $mark;
            }

            // Get evaluated competences for this subject
            $evaluated_competences = $entityManager->getRepository(EvaluatedCompetence::class)->findBy([
                'subject' => $subject,
                'classe' => $student->getClasse()
            ]);

            // Determine coefficient (numeric) from Coefficient entity or subject default
            $credit = null;
            $studentSpeciality = $student->getSpeciality();
            if ($studentSpeciality) {
                $coefEntity = $entityManager->getRepository(Coefficient::class)->findOneBy([
                    'subject' => $subject,
                    'speciality' => $studentSpeciality
                ]);
                if ($coefEntity) {
                    $credit = $coefEntity->getValue();
                }
            }
            if ($credit === null) {
                $credit = $subject->getCoefficient() ?? 0;
            }

            // Only include subjects that have marks in this term
            if (!empty($marksBySequence)) {
                $marksData[] = [
                    'subject' => $subject,
                    'marksBySequence' => $marksBySequence,
                    'credit' => $credit,
                    'evaluatedCompetences' => $evaluated_competences,
                    'subjectMarks' => $subjectMarks,
                    'sequenceCodes' => $sequenceCodes // Les codes de séquence de ce trimestre
                ];
            }
        }

        // Sort marksData by the SubjectGroup relevant to the student's speciality (falls back to first group)
        $studentSpec = $student->getSpeciality();
        usort($marksData, function ($a, $b) use ($studentSpec, $entityManager) {
            // Helper function to get the group sorting index for a subject entry
            $getGroupSortIndex = function ($entry) use ($studentSpec, $entityManager) {
                $subject = $entry['subject'];

                // Récupérer tous les SubjectGroups associés à cette matière
                $groups = $subject->getSubjectGroups();

                if ($groups && !$groups->isEmpty()) {
                    // Priorité 1: Trouver un groupe qui contient la spécialité de l'étudiant
                    foreach ($groups as $group) {
                        $groupSpecialities = $group->getSpeciality();

                        if ($groupSpecialities && $studentSpec && $groupSpecialities->contains($studentSpec)) {
                            // Ce groupe appartient à la spécialité de l'étudiant
                            return $group->getId(); 
                        } 
                    }

                    // Priorité 2: Trouver un groupe qui n'a PAS de spécialités spécifiques (groupe général)
                    foreach ($groups as $group) {
                        $groupSpecialities = $group->getSpeciality();

                        if (!$groupSpecialities || $groupSpecialities->isEmpty()) {
                            // Groupe général sans spécialité spécifique
                            return $group->getId();
                        }
                    }

                    // Priorité 3: Utiliser le premier groupe disponible (comme fallback)
                    $firstGroup = $groups->first();
                    return $firstGroup->getId();
                }

                // Aucun groupe trouvé, utiliser 0 pour mettre à la fin
                return PHP_INT_MAX;
            };

            // Get group sorting indices for both entries
            $aIndex = $getGroupSortIndex($a);
            $bIndex = $getGroupSortIndex($b);

            // Si même groupe, tri alphabétique par nom de matière
            if ($aIndex === $bIndex) {
                return strcmp($a['subject']->getSubjectLabel(), $b['subject']->getSubjectLabel());
            }

            // Sinon tri par index du groupe
            return $aIndex <=> $bIndex;
        });

        // Get class info
        $speciality = $student->getSpeciality();
        $totalStudents = $entityManager->getRepository(Student::class)->count([
            'speciality' => $speciality
//            'classe' => $student->getClasse()
        ]);

        // Calculate student's pass rate for this term
        $passedSubjects = 0;
        $totalValidSubjects = 0;
        $totalMxCoef = 0;
        $totalAvg = 0;
        $ttCoef = 0;

        foreach ($marksData as $mark) {
            $totalValidSubjects++;

            // Calculer la moyenne pour les séquences de ce trimestre
            $markValues = [];
            // 'credit' is now numeric coefficient value
            $coef = is_numeric($mark['credit']) ? (int)$mark['credit'] : 0;

            foreach ($mark['marksBySequence'] as $seqMark) {
                if ($seqMark) {
                    $markValues[] = $seqMark->getValue();
                }
            }

            if (!empty($markValues)) {
                $avg = array_sum($markValues) / count($markValues);

                $totalAvg += $avg;
                $totalMxCoef += ($coef * $avg);
                $ttCoef += $coef;

                if ($avg >= 10) {
                    $passedSubjects++;
                }
            }
        }

        $successRate = $totalValidSubjects > 0 ? ($passedSubjects / $totalValidSubjects) * 100 : 0;
        $moyenne = $ttCoef > 0 ? $totalMxCoef / $ttCoef : 0;

        // Get students in same class for ranking
        $classStudents = $entityManager->getRepository(Student::class)->findBy([
            'speciality' => $speciality
//            'classe' => $student->getClasse()
        ]);

        // Calculate rank for this student in this term
        $studentAverages = [];
        foreach ($classStudents as $clsStudent) {
            $clsRegistrations = $clsStudent->getRegistrations()->toArray();
            if (empty($clsRegistrations)) {
                $clsMarks = [];
            } else {
                $clsMarks = $entityManager->getRepository(Mark::class)->findBy([
                    'registration' => $clsRegistrations,
                    'sequence' => $sequences
                ]);
            }

            $subjectsAgg = [];
            foreach ($clsMarks as $m) {
                $sId = $m->getSubject()->getId();
                if (!isset($subjectsAgg[$sId])) {
                    $coef = $m->getSubject()->getCoefficient();
                    $clsSpec = $clsStudent->getSpeciality();
                    if ($clsSpec) {
                        $coefEntity = $entityManager->getRepository(Coefficient::class)->findOneBy([
                            'subject' => $m->getSubject(),
                            'speciality' => $clsSpec
                        ]);
                        if ($coefEntity) {
                            $coef = $coefEntity->getValue();
                        }
                    }
                    $subjectsAgg[$sId] = ['coef' => $coef, 'values' => []];
                }
                $subjectsAgg[$sId]['values'][] = $m->getValue();
            }

            $weightedSum = 0;
            $totalCoef = 0;
            foreach ($subjectsAgg as $sub) {
                if (!empty($sub['values'])) {
                    $avg = array_sum($sub['values']) / count($sub['values']);
                    $weightedSum += $avg * $sub['coef'];
                    $totalCoef += $sub['coef'];
                }
            }

            $finalAvg = $totalCoef > 0 ? ($weightedSum / $totalCoef) : 0;
            $studentAverages[$clsStudent->getId()] = $finalAvg;
        }

        arsort($studentAverages);
        $rank = null;
        $pos = 0;
        foreach ($studentAverages as $stuId => $avg) {
            $pos++;
            if ($stuId === $student->getId()) {
                $rank = $pos;
                break;
            }
        }

        // determine current school year (latest entry as fallback)
        $schoolYearLabel = $schoolYear ? $schoolYear->getSchoolYearLabel() : (date('Y') . '/' . (date('Y') + 1));

        // Get term label for display
        $termLabel = $term->getTermLabel();
        $termCode = $term->getTermCode();

        return $this->render('report_cart/index.html.twig', [
            'student' => $student,
            'marksData' => $marksData,
            'totalStudents' => $totalStudents,
            'successRate' => $successRate,
            'passedSubjects' => $passedSubjects,
            'totalSubjects' => $totalValidSubjects,
            'classRank' => $rank,
            'classSize' => count($classStudents),
            'schoolYearText' => $schoolYearLabel,
            'termLabel' => $termLabel,
            'termCode' => $termCode,
            'sequenceCodes' => $sequenceCodes, // Pour savoir quelles séquences afficher
            'totalAvg' => $totalAvg,
            'totalMxCoef' => $totalMxCoef,
            'ttCoef' => $ttCoef,
            'moyenne' => $moyenne,
            'xcludedClassesForFooter' => ['6ème', '6ème A', '6ème B', '6ème C', '5ème A', '5ème', '5ème B', '5ème C', '4ème A', '4ème B', '4ème C', '3ème A', '3ème B', '3ème C', 'F1', 'F1 A', 'F1 B', 'F1 C', 'F2', 'F2 A', 'F2 B', 'F2 C', 'F3', 'F3 A', 'F3 B', 'F3 C', 'F4', 'F4 A', 'F4 B', 'F4 C', 'F5', 'F5 A', 'F5 B', 'F5 C']
        ]);
    }

    #[Route('/report/class/{classeId}/term/{termId}', name: 'app_report_class', methods: ['GET'])]
    public function classReport(int $classeId, int $termId, EntityManagerInterface $entityManager): Response
    {
        if ($this->getUser() == null) {
            return $this->redirectToRoute('app_login');
        }

        // Get the class and term
        $classe = $entityManager->getRepository(Classe::class)->find($classeId);
        $term = $entityManager->getRepository(Term::class)->find($termId);

        if (!$classe || !$term) {
            throw $this->createNotFoundException('Class or Term not found');
        }

        // Get all sequences for this term
        $sequences = $entityManager->getRepository(Sequence::class)->findBy([
            'term' => $term
        ], ['sequenceCode' => 'ASC']);

        // Determine sequence codes for this term
        $sequenceCodes = [];
        foreach ($sequences as $sequence) {
            $sequenceCodes[] = $sequence->getSequenceCode();
            $schoolYear = $sequence->getSchoolYear();
        }

        // Get all students in the class (tous les étudiants)
        $allStudents = $entityManager->getRepository(Student::class)->findBy([
            'classe' => $classe
        ], ['speciality' => 'ASC', 'studentLastName' => 'ASC', 'studentName' => 'ASC']);

        // Extract unique specialities from students
        $specialities = [];
        $specialityMap = [];

        foreach ($allStudents as $student) {
            $speciality = $student->getSpeciality();
            if ($speciality && !isset($specialityMap[$speciality->getId()])) {
                $specialities[] = $speciality;
                $specialityMap[$speciality->getId()] = $speciality;
            }
        }

        // Get all subjects
        $subjects = $entityManager->getRepository(Subject::class)->findAll();

        $renderedBodies = [];
        $pageHead = null;

        foreach ($specialities as $speciality) {
            // Filter students for THIS speciality
            $students = array_filter($allStudents, function ($student) use ($speciality) {
                return $student->getSpeciality() && $student->getSpeciality()->getId() === $speciality->getId();
            });

            // Reset array keys
            $students = array_values($students);

            // Skip if no students in this speciality
            if (count($students) === 0) {
                continue;
            }

            // Add speciality header
            $specialityHeader = '
                <div style="text-align: center; margin: 20px 0; padding: 15px; background-color: #e9ecef; border: 2px solid #6c757d; border-radius: 5px;">
                    <h3 style="color: #495057;">Spécialité: ' . $speciality->getSpecialityLabel() . ' (' . $speciality->getSpecialityCode() . ')</h3>
                    <h4>Classe: ' . $classe->getClassLabel() . ' | Trimestre: ' . $term->getTermLabel() . '</h4>
                    <p style="font-size: 0.9rem; color: #6c757d;">Effectif: ' . count($students) . ' élève(s)</p>
                </div>
                <div style="text-align: center; margin-top: 40px; padding-top: 20px; font-size: 0.9rem; color: #6c757d; border-top: 1px solid #dee2e6;">
                    <div style="display: inline-block; text-align: left; max-width: 700px;">
                        <div style="margin-bottom: 5px;">
                            <strong>Logiciel de Gestion Scolaire LogixXYZ</strong> 
                            <span style="float: right;">Douala</span>
                        </div>
                        <div style="margin-bottom: 5px;">
                            © 2025 -' . date('Y') . ' LogixXYZ 
                            <span style="float: right;">Généré le ' . date('d/m/Y H:i:s') . '</span>
                        </div>
                        <div style="font-size: 0.65rem; color: #868e96; text-align: center; margin-top: 10px;">
                            Document généré automatiquement - Conservez ce fichier pour vos archives
                        </div>
                        <div style="font-size: 0.65rem; color: #868e96; text-align: center; margin-top: 10px;">
                            Email: issatengen12@gmail.com <br>
                            Tel:+237 680 369 185
                        </div>
                    </div>
                </div>
            ';

            // Calculate statistics FOR THIS SPECIALITY
            $specialityStudentsData = [];

            foreach ($students as $student) {
                // Build marks data for this student
                $marksDataForRender = [];
                $studentRegistrations = $student->getRegistrations()->toArray();

                foreach ($subjects as $subject) {
                    // Get marks only for sequences in this term
                    if (empty($studentRegistrations)) {
                        $subjectMarks = [];
                    } else {
                        $subjectMarks = $entityManager->getRepository(Mark::class)->findBy([
                            'subject' => $subject,
                            'registration' => $studentRegistrations,
                            'sequence' => $sequences
                        ]);
                    }

                    // Build mark data by sequence code
                    $marksBySequence = [];
                    foreach ($subjectMarks as $mark) {
                        $marksBySequence[$mark->getSequence()->getSequenceCode()] = $mark;
                    }

                    // Get evaluated competences for this subject
                    $evaluated_competences = $entityManager->getRepository(EvaluatedCompetence::class)->findBy([
                        'subject' => $subject,
                        'classe' => $student->getClasse()
                    ]);

                    // Determine numeric coefficient from Coefficient entity or subject default
                    $credit = null;
                    $studentSpecialityLocal = $student->getSpeciality();
                    if ($studentSpecialityLocal) {
                        $coefEntityLocal = $entityManager->getRepository(Coefficient::class)->findOneBy([
                            'subject' => $subject,
                            'speciality' => $studentSpecialityLocal
                        ]);
                        if ($coefEntityLocal) {
                            $credit = $coefEntityLocal->getValue();
                        }
                    }
                    if ($credit === null) {
                        $credit = $subject->getCoefficient() ?? 0;
                    }

                    // Only include subjects that have marks in this term
                    if (!empty($marksBySequence)) {
                        $marksDataForRender[] = [
                            'subject' => $subject,
                            'marksBySequence' => $marksBySequence,
                            'credit' => $credit,
                            'evaluatedCompetences' => $evaluated_competences,
                            'subjectMarks' => $subjectMarks,
                            'sequenceCodes' => $sequenceCodes
                        ];
                    }
                }

                // Sort marksDataForRender by the SubjectGroup relevant to the current speciality (falls back to first group)
                $specForSort = $studentSpecialityLocal;
                usort($marksDataForRender, function ($a, $b) use ($specForSort) {
                    $getGroupId = function ($entry) use ($specForSort) {
                        $groups = $entry['subject']->getSubjectGroups();
                        $id = 0;
                        if ($groups && !$groups->isEmpty()) {
                            foreach ($groups as $g) {
                                $specs = $g->getSpeciality();
                                if ($specs && $specForSort && $specs->contains($specForSort)) {
                                    $id = $g->getId();
                                    break;
                                }
                            }
                            if ($id === 0) {
                                $id = $groups->first()->getId();
                            }
                        }
                        return $id;
                    };

                    $ai = $getGroupId($a);
                    $bi = $getGroupId($b);
                    if ($ai === $bi) {
                        return strcmp($a['subject']->getSubjectLabel(), $b['subject']->getSubjectLabel());
                    }
                    return $ai <=> $bi;
                });

                // Calculate student's pass rate for this term
                $passedSubjects = 0;
                $totalValidSubjects = 0;
                $totalMxCoef = 0;
                $totalAvg = 0;
                $ttCoef = 0;

                foreach ($marksDataForRender as $mark) {
                    $totalValidSubjects++;

                    $markValues = [];
                    $coef = is_numeric($mark['credit']) ? (int)$mark['credit'] : 0;

                    foreach ($mark['marksBySequence'] as $seqMark) {
                        if ($seqMark) {
                            $markValues[] = $seqMark->getValue();
                        }
                    }

                    if (!empty($markValues)) {
                        $avg = array_sum($markValues) / count($markValues);

                        $totalAvg += $avg;
                        $totalMxCoef += ($coef * $avg);
                        $ttCoef += $coef;

                        if ($avg >= 10) {
                            $passedSubjects++;
                        }
                    }
                }

                $successRate = $totalValidSubjects > 0 ? ($passedSubjects / $totalValidSubjects) * 100 : 0;
                $moyenne = $ttCoef > 0 ? $totalMxCoef / $ttCoef : 0;

                // Store student data for ranking within this speciality
                $specialityStudentsData[$student->getId()] = [
                    'student' => $student,
                    'marksData' => $marksDataForRender,
                    'passedSubjects' => $passedSubjects,
                    'totalValidSubjects' => $totalValidSubjects,
                    'successRate' => $successRate,
                    'moyenne' => $moyenne,
                    'totalAvg' => $totalAvg,
                    'totalMxCoef' => $totalMxCoef,
                    'ttCoef' => $ttCoef
                ];
            }

            // Calculate ranking WITHIN THIS SPECIALITY
            $studentAverages = [];
            foreach ($specialityStudentsData as $studentId => $studentData) {
                $studentAverages[$studentId] = $studentData['moyenne'];
            }

            // Sort by average (descending) for ranking
            arsort($studentAverages);

            // Assign ranks within this speciality
            $rankedStudentsData = [];
            $pos = 1;
            foreach ($studentAverages as $studentId => $average) {
                $studentData = $specialityStudentsData[$studentId];
                $studentData['classRank'] = $pos; // Rang dans la spécialité
                $studentData['classSize'] = count($students); // Taille de la spécialité
                $rankedStudentsData[] = $studentData;
                $pos++;
            }

            // Get school year
            $schoolYearLabel = $schoolYear ? $schoolYear->getSchoolYearLabel() : (date('Y') . '/' . (date('Y') + 1));

            // Get term label
            $termLabel = $term->getTermLabel();
            $termCode = $term->getTermCode();

            // Render each student in this speciality
            $specialityBodies = [];

            foreach ($rankedStudentsData as $idx => $studentData) {
                // Determine if student has English subject
                $hasEnglishSubject = false;
                foreach ($studentData['marksData'] as $mark) {
                    $subjectCode = $mark['subject']->getSubjectCode();
                    if (in_array($subjectCode, ['ANG', '0535', 'EN'])) {
                        $hasEnglishSubject = true;
                        break;
                    }
                }

                // If still false, check student's language
                if (!$hasEnglishSubject && $studentData['student']->getLanguage()) {
                    $hasEnglishSubject = $studentData['student']->getLanguage()->getCode() === 'EN';
                }

                // Prepare context for rendering
                $context = [
                    'student' => $studentData['student'],
                    'marksData' => $studentData['marksData'],
                    'totalStudents' => $studentData['classSize'], // Effectif de la spécialité
                    'successRate' => $studentData['successRate'],
                    'passedSubjects' => $studentData['passedSubjects'],
                    'totalSubjects' => $studentData['totalValidSubjects'],
                    'classRank' => $studentData['classRank'], // Rang dans la spécialité
                    'classSize' => $studentData['classSize'], // Taille de la spécialité
                    'schoolYearText' => $schoolYearLabel,
                    'termLabel' => $termLabel,
                    'termCode' => $term->getTermCode(),
                    'sequenceCodes' => $sequenceCodes,
                    'totalAvg' => $studentData['totalAvg'],
                    'totalMxCoef' => $studentData['totalMxCoef'],
                    'ttCoef' => $studentData['ttCoef'],
                    'moyenne' => $studentData['moyenne'],
                    'hasEnglishSubject' => $hasEnglishSubject,
                    'xcludedClassesForFooter' => ['6ème', '6ème A', '6ème B', '6ème C', '5ème A', '5ème', '5ème B', '5ème C', '4ème A', '4ème B', '4ème C', '3ème A', '3ème B', '3ème C', 'F1', 'F1 A', 'F1 B', 'F1 C', 'F2', 'F2 A', 'F2 B', 'F2 C', 'F3', 'F3 A', 'F3 B', 'F3 C', 'F4', 'F4 A', 'F4 B', 'F4 C', 'F5', 'F5 A', 'F5 B', 'F5 C']
                ];

                $html = $this->renderView('report_cart/index.html.twig', $context);

                // Extract body content
                if ($idx === 0 && empty($renderedBodies)) {
                    // First student of first speciality - keep header
                    $posBodyStart = stripos($html, '<body');
                    if ($posBodyStart !== false) {
                        $posBodyStart = strpos($html, '>', $posBodyStart) + 1;
                        $pageHead = substr($html, 0, $posBodyStart);
                        $body = substr($html, $posBodyStart);
                    } else {
                        $pageHead = '';
                        $body = $html;
                    }
                } else {
                    // Extract only body content
                    $posBodyStart = stripos($html, '<body');
                    $posBodyEnd = stripos($html, '</body>');
                    if ($posBodyStart !== false && $posBodyEnd !== false) {
                        $posBodyStart = strpos($html, '>', $posBodyStart) + 1;
                        $body = substr($html, $posBodyStart, $posBodyEnd - $posBodyStart);
                    } else {
                        $body = $html;
                    }
                }

                $body = preg_replace('#</body>\s*</html>\s*$#i', '', $body);
                $specialityBodies[] = $body;
            }

            // Add speciality header and bodies to main output
            if (!empty($specialityBodies)) {
                if (!empty($renderedBodies)) {
                    // Add page break between specialities
//                   $renderedBodies[] = '<div style="page-break-before: always;"></div>';
                }
                $renderedBodies[] = $specialityHeader;
                $renderedBodies = array_merge($renderedBodies, $specialityBodies);
            }
        }

        $finalHtml = ($pageHead ?? '') . implode("\n<hr style=\"page-break-after:always;\">\n", $renderedBodies) . "</body></html>";

        return new Response($finalHtml);
    }

    /**
     * Fonction utilitaire pour obtenir le SubjectGroup approprié pour une matière et une spécialité
     */
    private function getRelevantSubjectGroupForStudent(Subject $subject, $studentSpeciality): ?SubjectGroup
    {
        $groups = $subject->getSubjectGroups();

        if (!$groups || $groups->isEmpty()) {
            return null;
        }

        // 1. Chercher un groupe qui contient la spécialité de l'étudiant
        foreach ($groups as $group) {
            $groupSpecialities = $group->getSpeciality();
            if ($groupSpecialities && $studentSpeciality && $groupSpecialities->contains($studentSpeciality)) {
                return $group;
            }
        }

        // 2. Chercher un groupe sans spécialités spécifiques (général)
        foreach ($groups as $group) {
            $groupSpecialities = $group->getSpeciality();
            if (!$groupSpecialities || $groupSpecialities->isEmpty()) {
                return $group;
            }
        }

        // 3. Retourner le premier groupe comme fallback
        return $groups->first();
    }
}
<?php

namespace App\Controller;

use App\Entity\Classe;
use App\Entity\Mark;
use App\Entity\Registration;
use App\Entity\Term;
use App\Service\CurrentUserService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MarkEntryStatusController extends AbstractController
{
    #[Route('/mark/entry-status', name: 'app_mark_entry_status', methods: ['GET'])]
    public function index(
        Request $request,
        EntityManagerInterface $entityManager,
        CurrentUserService $currentUserService,
    ): Response {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        if (!$currentUserService->hasAdminAccess() && !$currentUserService->hasDeanAccess()) {
            $this->addFlash('error', 'Accès non autorisé.');
            return $this->redirectToRoute('app_dashboard');
        }

        $context = $currentUserService->getContext();
        $school = $context['school'];
        $schoolYear = $context['schoolYear'];

        if (!$school || !$schoolYear) {
            $this->addFlash('error', 'A school and school year must be selected.');
            return $this->redirectToRoute('app_dashboard');
        }

        $classes = $entityManager->getRepository(Classe::class)->findBy(
            ['school' => $school, 'shoolYear' => $schoolYear],
            ['classLabel' => 'ASC'],
        );
        $terms = $entityManager->getRepository(Term::class)->findBy(
            ['schoolYear' => $schoolYear],
            ['termCode' => 'ASC'],
        );

        $selectedClass = null;
        $selectedTerm  = null;
        $sequences     = [];
        $rows          = [];
        $pendingEntries = [];
        $expectedCount = 0;
        $markCountsByAssignment = [];

        if ($classes && $terms) {
            $classId = $request->query->getInt('classId');
            $termId  = $request->query->getInt('termId');

            $selectedClass = $classId
                ? $entityManager->getRepository(Classe::class)->findOneBy([
                    'id' => $classId, 'school' => $school, 'shoolYear' => $schoolYear,
                ])
                : $classes[0];

            $selectedTerm = $termId
                ? $entityManager->getRepository(Term::class)->findOneBy([
                    'id' => $termId, 'schoolYear' => $schoolYear,
                ])
                : $terms[0];

            if (!$selectedClass || !$selectedTerm) {
                throw $this->createNotFoundException('The selected class or term is not available.');
            }

            $sequences = $selectedTerm->getSequences()->toArray();
            usort(
                $sequences,
                static fn ($left, $right): int => strcmp(
                    (string) $left->getSequenceLabel(),
                    (string) $right->getSequenceLabel(),
                ),
            );

            // Expected active registrations in this class
            $expectedCount = (int) $entityManager->createQueryBuilder()
                ->select('COUNT(DISTINCT registration.id)')
                ->from(Registration::class, 'registration')
                ->innerJoin('registration.student', 'student')
                ->where('student.classe = :classe')
                ->andWhere('registration.schoolYear = :schoolYear')
                ->andWhere('registration.status = :status')
                ->setParameter('classe', $selectedClass)
                ->setParameter('schoolYear', $schoolYear)
                ->setParameter('status', 'A')
                ->getQuery()
                ->getSingleScalarResult();

            // Marks already entered grouped by teacher/subject/sequence
            $markCounts = [];
            if ($sequences) {
                $markCounts = $entityManager->createQueryBuilder()
                    ->select('IDENTITY(mark.User) AS teacherId')
                    ->addSelect('IDENTITY(mark.subject) AS subjectId')
                    ->addSelect('IDENTITY(mark.sequence) AS sequenceId')
                    ->addSelect('COUNT(DISTINCT registration.id) AS filledCount')
                    ->from(Mark::class, 'mark')
                    ->innerJoin('mark.registration', 'registration')
                    ->innerJoin('registration.student', 'student')
                    ->innerJoin('mark.sequence', 'sequence')
                    ->innerJoin('sequence.term', 'term')
                    ->where('student.classe = :classe')
                    ->andWhere('registration.schoolYear = :schoolYear')
                    ->andWhere('registration.status = :status')
                    ->andWhere('term = :term')
                    ->groupBy('mark.User')
                    ->addGroupBy('mark.subject')
                    ->addGroupBy('mark.sequence')
                    ->setParameter('classe', $selectedClass)
                    ->setParameter('schoolYear', $schoolYear)
                    ->setParameter('status', 'A')
                    ->setParameter('term', $selectedTerm)
                    ->getQuery()
                    ->getArrayResult();
            }

            foreach ($markCounts as $markCount) {
                $key = $markCount['teacherId'] . ':' . $markCount['subjectId'] . ':' . $markCount['sequenceId'];
                $markCountsByAssignment[$key] = (int) $markCount['filledCount'];
            }

            // Loop through ALL subjects of the class
            foreach ($selectedClass->getSubjects() as $subject) {
                $teachers = $subject->getUser(); // Collection of teachers

                // Case A: Subject has NO teacher assigned → still display it
                if ($teachers->isEmpty()) {
                    $sequenceStatuses = [];
                    foreach ($sequences as $sequence) {
                        $sequenceStatuses[] = [
                            'sequence'     => $sequence,
                            'filledCount'  => 0,
                            'status'       => 'no_teacher',
                        ];
                    }

                    $rows[] = [
                        'subject'          => $subject,
                        'teacher'          => null,
                        'sequenceStatuses' => $sequenceStatuses,
                    ];

                    // Also flag every sequence in pending list
                    foreach ($sequences as $sequence) {
                        $pendingEntries[] = [
                            'subject'      => $subject,
                            'teacher'      => null,
                            'sequence'     => $sequence,
                            'filledCount'  => 0,
                            'missingCount' => $expectedCount,
                            'status'       => 'no_teacher',
                        ];
                    }
                    continue;
                }

                // Case B: One row per (subject, teacher)
                foreach ($teachers as $teacher) {
                    $sequenceStatuses = [];

                    foreach ($sequences as $sequence) {
                        $key = $teacher->getId() . ':' . $subject->getId() . ':' . $sequence->getId();
                        $filledCount = $markCountsByAssignment[$key] ?? 0;

                        $status = match (true) {
                            $expectedCount === 0  => 'no_students',
                            $filledCount === 0    => 'not_started',
                            $filledCount < $expectedCount => 'partial',
                            default               => 'complete',
                        };

                        $sequenceStatuses[] = [
                            'sequence'    => $sequence,
                            'filledCount' => $filledCount,
                            'status'      => $status,
                        ];

                        if (in_array($status, ['not_started', 'partial'], true)) {
                            $pendingEntries[] = [
                                'subject'      => $subject,
                                'teacher'      => $teacher,
                                'sequence'     => $sequence,
                                'filledCount'  => $filledCount,
                                'missingCount' => $expectedCount - $filledCount,
                                'status'       => $status,
                            ];
                        }
                    }

                    $rows[] = [
                        'subject'          => $subject,
                        'teacher'          => $teacher,
                        'sequenceStatuses' => $sequenceStatuses,
                    ];
                }
            }
        }

        return $this->render('mark/entry_status.html.twig', [
            'classes'        => $classes,
            'terms'          => $terms,
            'selectedClass'  => $selectedClass,
            'selectedTerm'   => $selectedTerm,
            'sequences'      => $sequences,
            'rows'           => $rows,
            'pendingEntries' => $pendingEntries,
            'expectedCount'  => $expectedCount,
        ]);
    }
}
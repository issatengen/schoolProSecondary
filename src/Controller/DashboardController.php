<?php

namespace App\Controller;

use App\Entity\Classe;
use App\Entity\Student;
use App\Entity\Subject;
use App\Entity\Mark;
use App\Entity\Sequence;
use App\Entity\Term;
use App\Entity\User;
use App\Entity\Speciality;
use App\Entity\SchoolYear;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/', name: '/')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        if($this->getUser() == null){
            return $this->redirectToRoute('app_login');
        }

        // Récupérer l'utilisateur connecté
        $user = $this->getUser();

        // Vérifier les rôles de l'utilisateur
        $hasPublicAccess = false;
        foreach ($user->getRoll() as $role) {
            if (in_array($role->getRoleCode(), ['ADMIN', 'DIRECTOR', 'HEAD_TEACHER','SUPERADMIN'])) {
                $hasPublicAccess = true;
                break;
            }
        }

        if ($hasPublicAccess) {
            // Vue administrateur/directeur
            return $this->adminDashboard($entityManager);
        } else {
            // Vue enseignant
            return $this->teacherDashboard($entityManager);
        }
    }

    private function adminDashboard(EntityManagerInterface $entityManager): Response
    {
        // 1. Statistiques principales
        $totalStudents = $entityManager->getRepository(Student::class)->count([]);
        $totalClasses = $entityManager->getRepository(Classe::class)->count([]);
        $totalSubjects = $entityManager->getRepository(Subject::class)->count([]);
        $totalUsers = $entityManager->getRepository(User::class)->count([]);

        // 2. Récupérer toutes les classes pour les métriques
        $classes = $entityManager->getRepository(Classe::class)->findAll();
        $classMetrics = [];
        $classLabels = [];
        $classAverages = [];
        $classPassRates = [];

        $overallTotalMarks = 0;
        $overallTotalCount = 0;
        $overallPassCount = 0;
        $overallFailCount = 0;

        foreach ($classes as $classe) {
            $students = $entityManager->getRepository(Student::class)->findBy(['classe' => $classe]);

            $classTotalMarks = 0;
            $classMarkCount = 0;
            $classPassCount = 0;
            $classFailCount = 0;

            foreach ($students as $student) {
                // Récupérer toutes les notes de l'étudiant via ses registrations
                $registrations = $student->getRegistrations();

                foreach ($registrations as $registration) {
                    // Récupérer les notes pour chaque registration
                    $marks = $entityManager->getRepository(Mark::class)->findBy([
                        'registration' => $registration
                    ]);

                    foreach ($marks as $mark) {
                        $classTotalMarks += $mark->getValue();
                        $classMarkCount++;

                        if ($mark->getValue() >= 10) {
                            $classPassCount++;
                            $overallPassCount++;
                        } else {
                            $classFailCount++;
                            $overallFailCount++;
                        }
                    }
                }
            }

            $classAverage = $classMarkCount > 0 ? $classTotalMarks / $classMarkCount : 0;
            $passRate = $classMarkCount > 0 ? ($classPassCount / $classMarkCount) * 100 : 0;

            $classMetrics[] = [
                'class' => $classe,
                'average' => $classAverage,
                'passRate' => $passRate,
                'passCount' => $classPassCount,
                'failCount' => $classFailCount,
                'totalMarks' => $classMarkCount
            ];

            $classLabels[] = $classe->getClassLabel() ?: $classe->getClassCode();
            $classAverages[] = round($classAverage, 2);
            $classPassRates[] = round($passRate, 2);

            $overallTotalMarks += $classTotalMarks;
            $overallTotalCount += $classMarkCount;
        }

        // 3. Calcul des moyennes globales
        $overallAverage = $overallTotalCount > 0 ? round($overallTotalMarks / $overallTotalCount, 2) : 0;
        $overallPassRate = $overallTotalCount > 0 ? round(($overallPassCount / $overallTotalCount) * 100, 2) : 0;

        // 4. Top 5 étudiants (toutes classes confondues)
        $allStudents = $entityManager->getRepository(Student::class)->findAll();
        $studentAverages = [];

        foreach ($allStudents as $student) {
            $marks = $entityManager->getRepository(Mark::class)->findBy(['user' => $student->getUser()]);

            if (count($marks) > 0) {
                $total = 0;
                foreach ($marks as $mark) {
                    $total += $mark->getValue();
                }
                $average = $total / count($marks);

                $studentAverages[] = [
                    'student' => $student,
                    'avg' => round($average, 2)
                ];
            }
        }

        // Trier par moyenne décroissante
        usort($studentAverages, function($a, $b) {
            return $b['avg'] <=> $a['avg'];
        });

        $topStudents = array_slice($studentAverages, 0, 5);

        // 5. Étudiants récemment enregistrés (les 5 derniers)
        $recentStudents = $entityManager->getRepository(Student::class)
            ->findBy([], ['id' => 'DESC'], 5);

        // 6. Meilleurs par matière
        $subjects = $entityManager->getRepository(Subject::class)->findAll();
        $subjectRanks = [];

        foreach ($subjects as $subject) {
            // Récupérer toutes les notes pour cette matière
            $marks = $entityManager->getRepository(Mark::class)->findBy(
                ['subject' => $subject],
                ['value' => 'DESC'],
                3 // Top 3 par matière
            );

            $performers = [];
            foreach ($marks as $mark) {
                // Trouver l'étudiant correspondant
                $student = $entityManager->getRepository(Student::class)->findOneBy([
                    'user' => $mark->getUser()
                ]);

                if ($student) {
                    $performers[] = [
                        'student' => $student,
                        'avg' => $mark->getValue(),
                        'mark' => $mark
                    ];
                }
            }

            if (!empty($performers)) {
                $subjectRanks[$subject->getSubjectLabel()] = $performers;
            }
        }

        // 7. Dernières données pour le footer
//        $latestMarks = $entityManager->getRepository(Mark::class)
//            ->findBy([], ['date' => 'DESC'], 5);

        return $this->render('dashboard/index.html.twig', [
            'totalStudents' => $totalStudents,
            'totalClasses' => $totalClasses,
            'totalSubjects' => $totalSubjects,
            'totalUsers' => $totalUsers,
            'classMetrics' => $classMetrics,
            'overallAverage' => $overallAverage,
            'overallPassRate' => $overallPassRate,
            'totalPassCount' => $overallPassCount,
            'totalFailCount' => $overallFailCount,
            'classLabels' => $classLabels,
            'classAverages' => $classAverages,
            'classPassRates' => $classPassRates,
            'topStudents' => $topStudents,
            'recentStudents' => $recentStudents,
            'subjectRanks' => $subjectRanks,
//            'latestMarks' => $latestMarks,
            'has_public_access' => true,
        ]);
    }

    private function teacherDashboard(EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();

        // Récupérer les matières assignées à l'enseignant
        $assignedSubjects = $user->getSubjct();

        // Préparer les données pour chaque matière
        $subjectData = [];

        foreach ($assignedSubjects as $subject) {
            // Récupérer les notes pour cette matière
            $marks = $entityManager->getRepository(Mark::class)->findBy([
                'subject' => $subject,
                'user' => $user // L'enseignant qui a saisi les notes
            ]);

            $totalMarks = 0;
            $markCount = 0;
            $passCount = 0;

            foreach ($marks as $mark) {
                $totalMarks += $mark->getValue();
                $markCount++;

                if ($mark->getValue() >= 10) {
                    $passCount++;
                }
            }

            $average = $markCount > 0 ? round($totalMarks / $markCount, 2) : 0;
            $passRate = $markCount > 0 ? round(($passCount / $markCount) * 100, 2) : 0;

            $subjectData[] = [
                'subject' => $subject,
                'average' => $average,
                'passRate' => $passRate,
                'totalMarks' => $markCount,
                'passCount' => $passCount
            ];
        }

        // Dernières notes saisies
//        $latestMarks = $entityManager->getRepository(Mark::class)
//            ->findBy(
//                ['user' => $user],
//                ['date' => 'DESC'],
//                10
//            );

        return $this->render('dashboard/teacher.html.twig', [
            'assignedSubjects' => $assignedSubjects,
            'subjectData' => $subjectData,
//            'latestMarks' => $latestMarks,
            'has_public_access' => false,
        ]);
    }

    #[Route('//class/{id}', name: 'app_dashboard_class')]
    public function classDashboard(int $id, EntityManagerInterface $entityManager): Response
    {
        if($this->getUser() == null){
            return $this->redirectToRoute('app_login');
        }

        $classe = $entityManager->getRepository(Classe::class)->find($id);

        if (!$classe) {
            throw $this->createNotFoundException('Classe non trouvée');
        }

        // Récupérer les étudiants de la classe
        $students = $entityManager->getRepository(Student::class)->findBy(['classe' => $classe]);

        $studentData = [];
        $classTotalMarks = 0;
        $classMarkCount = 0;
        $classPassCount = 0;

        foreach ($students as $student) {
            $marks = $entityManager->getRepository(Mark::class)->findBy(['user' => $student->getUser()]);

            $studentTotal = 0;
            $studentCount = 0;
            $studentPassCount = 0;

            foreach ($marks as $mark) {
                $studentTotal += $mark->getValue();
                $studentCount++;

                if ($mark->getValue() >= 10) {
                    $studentPassCount++;
                    $classPassCount++;
                }

                $classTotalMarks += $mark->getValue();
                $classMarkCount++;
            }

            $studentAverage = $studentCount > 0 ? round($studentTotal / $studentCount, 2) : 0;
            $studentPassRate = $studentCount > 0 ? round(($studentPassCount / $studentCount) * 100, 2) : 0;

            $studentData[] = [
                'student' => $student,
                'average' => $studentAverage,
                'passRate' => $studentPassRate,
                'totalMarks' => $studentCount,
                'passCount' => $studentPassCount
            ];
        }

        // Trier les étudiants par moyenne
        usort($studentData, function($a, $b) {
            return $b['average'] <=> $a['average'];
        });

        $classAverage = $classMarkCount > 0 ? round($classTotalMarks / $classMarkCount, 2) : 0;
        $classPassRate = $classMarkCount > 0 ? round(($classPassCount / $classMarkCount) * 100, 2) : 0;

        // Récupérer les matières de la classe
        $subjects = $classe->getSubject();

        return $this->render('dashboard/class.html.twig', [
            'classe' => $classe,
            'students' => $students,
            'studentData' => $studentData,
            'classAverage' => $classAverage,
            'classPassRate' => $classPassRate,
            'classPassCount' => $classPassCount,
            'classMarkCount' => $classMarkCount,
            'subjects' => $subjects,
        ]);
    }

    #[Route('/contact', name: 'app_contact', methods: ['GET'])]
    public function contact(EntityManagerInterface $entityManager): Response
    {
        return $this->render('dashboard/contact.html.twig', []);
    }
}

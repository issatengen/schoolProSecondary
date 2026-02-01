<?php

namespace App\Controller;

use App\Entity\StudentAttendance;
use App\Entity\Classe;
use App\Entity\Student;
use App\Entity\Registration;
use App\Form\StudentAttendanceForm;
use App\Repository\StudentAttendanceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/studentattendance')]
final class StudentAttendanceController extends AbstractController
{
    #[Route(name: 'app_student_attendance_index', methods: ['GET'])]
    public function index(StudentAttendanceRepository $studentAttendanceRepository, EntityManagerInterface $entityManager): Response
    {
        $currentUser = $this->getUser();
        $roles = [];
        if (method_exists($currentUser, 'getRoles')) {
            $roles = $currentUser->getRoles();
        }

        // Accept both raw codes (e.g. 'ADMIN') or Symfony-style (e.g. 'ROLE_ADMIN')
        $allowed = ['ADMIN', 'SUPERADMIN', 'ROLE_ADMIN', 'ROLE_SUPERADMIN'];
        $hasAccess = (bool) array_intersect($roles, $allowed);

        if(!$hasAccess){
            $this->addFlash('success', 'You have successfully done the row call.');
            return $this->redirectToRoute('app_dashboard');
        }
        $classes = $entityManager->getRepository(Classe::class)->findAll();
        return $this->render('student_attendance/index.html.twig', [
            'student_attendances' => $studentAttendanceRepository->findAll(),
            'classes' => $classes,
        ]);
    }
    #[Route('/filtered', name: 'app_student_attendance_export', methods: ['POST'])]
    public function exportFiltered(Request $request, StudentAttendanceRepository $studentAttendanceRepository, EntityManagerInterface $entityManager): Response
    {
        $classes = $entityManager->getRepository(Classe::class)->findAll();
        $classeId = $request->request->get('classe_id'); // POST -> request
        $dateStart = $request->request->get('date_start');
        $dateEnd = $request->request->get('date_end');

        // Utiliser QueryBuilder
        $queryBuilder = $studentAttendanceRepository->createQueryBuilder('sa')
            ->join('sa.registration', 'r')
            ->join('r.student', 's')
            ->orderBy('sa.date', 'DESC');

        // Filtre par classe
        if ($classeId && $classeId !== '') {
            $queryBuilder->andWhere('s.classe = :classeId')
                ->setParameter('classeId', $classeId);
        }
        
        // Filtre par intervalle de dates
        if ($dateStart && $dateEnd) {
            // Les deux dates sont fournies
            $start = new \DateTime($dateStart);
            $start->setTime(0, 0, 0);
            
            $end = new \DateTime($dateEnd);
            $end->setTime(23, 59, 59);
            
            $queryBuilder->andWhere('sa.date BETWEEN :dateStart AND :dateEnd')
                ->setParameter('dateStart', $start)
                ->setParameter('dateEnd', $end);
                
        } elseif ($dateStart && !$dateEnd) {
            // Seulement date de début
            $start = new \DateTime($dateStart);
            $start->setTime(0, 0, 0);
            
            $queryBuilder->andWhere('sa.date >= :dateStart')
                ->setParameter('dateStart', $start);
                
        } elseif (!$dateStart && $dateEnd) {
            // Seulement date de fin
            $end = new \DateTime($dateEnd);
            $end->setTime(23, 59, 59);
            
            $queryBuilder->andWhere('sa.date <= :dateEnd')
                ->setParameter('dateEnd', $end);
        }

        $studentAttendances = $queryBuilder->getQuery()->getResult();

        return $this->render('student_attendance/filtered.html.twig', [
            'student_attendances' => $studentAttendances,
            'classes' => $classes,
            'selected_classe' => $entityManager->getRepository(Classe::class)->find($classeId),
            'selected_date_start' => $dateStart,
            'selected_date_end' => $dateEnd,
        ]);
    }

    #[Route('attPerStud/{classeId}', name: 'app_export_attendance', methods: ['GET', 'POST'])]
    public function attendancesPerStudent(Request $request, EntityManagerInterface $entityManager, int $classeId): Response
    {
        $classe = $entityManager->getRepository(Classe::class)->find($classeId);
        if (!$classe) {
            throw $this->createNotFoundException('Classe not found');
        }

        // Récupérer les étudiants de cette classe via les inscriptions
        $registrations = $entityManager->getRepository(Registration::class)->createQueryBuilder('r')
            ->join('r.student', 's')
            ->where('s.classe = :classe')
            ->setParameter('classe', $classe)
            ->getQuery()
            ->getResult();

        // GÉRER LA SOUMISSION POST POUR L'EXPORT
        if ($request->isMethod('POST')) {
            $dateStart = $request->request->get('date_start');
            $dateEnd = $request->request->get('date_end');
            
            // On cherche les eleves de cette classe et leur student attendances entre les deux dates
            $registrationIds = array_map(function($reg) {
                return $reg->getId();
            }, $registrations);
            
            // POUR TESTER : Créer une réponse simple
            $response = new Response();
            $response->setContent(json_encode([
                'status' => 'success',
                'message' => 'Données reçues',
                'date_start' => $dateStart,
                'date_end' => $dateEnd,
                'classe' => $classe->getClassLabel()
            ]));
            // $response->headers->set('Content-Type', 'application/json');
            
            return $response;
            
            // OU rediriger avec les paramètres
            return $this->redirectToRoute('app_class_attendance_export', [
                'classe' => $entityManager->getRepository(Classe::class)->find($classeId)->getId(),
                'date_start' => $dateStart,
                'date_end' => $dateEnd
            ]);
        }

        return $this->render('student_attendance/attendances_per_student.html.twig', [
            'registrations' => $registrations,
            'classe' => $classe,
            'selected_date_start' => $request->query->get('date_start'),
            'selected_date_end' => $request->query->get('date_end'),
        ]);
    }

    #[Route('/new/{classeId}', name: 'app_student_attendance_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, int $classeId): Response
    {
        $studentAttendance = new StudentAttendance();
        $form = $this->createForm(StudentAttendanceForm::class, $studentAttendance);
        $form->handleRequest($request);
        
        // Récupérer la classe
        $classe = $entityManager->getRepository(Classe::class)->find($classeId);
        if (!$classe) {
            throw $this->createNotFoundException('Classe not found');
        }

        $present = $request->get('present', []);
        
        // Récupérer les étudiants de cette classe via les inscriptions
        $studentsOfClasse = [];
        $registrations = $entityManager->getRepository(Registration::class)->createQueryBuilder('r')
            ->join('r.student', 's')
            ->where('s.classe = :classe')
            ->setParameter('classe', $classe)
            ->getQuery()
            ->getResult();
        
        if ($form->isSubmitted() && $form->isValid()) {
            foreach ($registrations as $registration) {
                if (in_array($registration->getId(), $present)) {
                    $status = 1; // Présent
                }else{
                    $status = 0; // Absent
                }
                // Créer une entrée StudentAttendance pour chaque étudiant
                $studentAttendance = new StudentAttendance();
                $studentAttendance->setDate(new \DateTime());
                $studentAttendance->setTime(new \DateTime());
                $studentAttendance->addRegistration($registration);
                $studentAttendance->setUser($this->getUser());
                $studentAttendance->setStatus($status);
                $entityManager->persist($studentAttendance);
            }
            $entityManager->flush();

            return $this->redirectToRoute('app_student_attendance_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('student_attendance/new.html.twig', [
            'student_attendance' => $studentAttendance,
            'form' => $form->createView(),
            'registrations' => $registrations,
            'classe' => $classe,
        ]);
    }

    #[Route('/{id}', name: 'app_student_attendance_show', methods: ['GET'])]
    public function show(StudentAttendance $studentAttendance): Response
    {
        return $this->render('student_attendance/show.html.twig', [
            'student_attendance' => $studentAttendance,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_student_attendance_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, StudentAttendance $studentAttendance, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(StudentAttendanceForm::class, $studentAttendance);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_student_attendance_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('student_attendance/edit.html.twig', [
            'student_attendance' => $studentAttendance,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_student_attendance_delete', methods: ['POST'])]
    public function delete(Request $request, StudentAttendance $studentAttendance, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$studentAttendance->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($studentAttendance);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_student_attendance_index', [], Response::HTTP_SEE_OTHER);
    }
}

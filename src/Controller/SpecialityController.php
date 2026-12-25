<?php

namespace App\Controller;

use App\Entity\Speciality;
use App\Entity\Classe;
use App\Entity\School;
use App\Entity\User;
use App\Entity\SchoolYear;
use App\Entity\Term;
use App\Entity\Student;
use App\Entity\Level;
use App\Form\SpecialityForm;
use App\Repository\SpecialityRepository;
use App\Repository\TermRepository;
use App\Service\CurrentUserService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/speciality')]
final class SpecialityController extends AbstractController
{

    #[Route(name: 'app_speciality_index', methods: ['GET'])]
    public function index(
        Request $request,
        EntityManagerInterface $entityManager,
        SpecialityRepository $specialityRepository,
        CurrentUserService $currentUserService
    ): Response {
        if ($this->getUser() == null) {
            return $this->redirectToRoute('app_login');
        }

        if (!$currentUserService->hasAdminAccess() && !$currentUserService->hasDeanAccess() && !$currentUserService->hasTeacherAccess()) {
            $this->addFlash('error', 'Accès non autorisé.');
            return $this->redirectToRoute('app_dashboard');
        }

        $session = $request->getSession();
        $schoolYearId = $session->get('school_year_id');
        $schoolId = $session->get('current_school_id');
        $currentSchoolYear = null;
        $currentSchool = null;
        if ($schoolYearId && $schoolId) {
            $currentSchoolYear = $entityManager->getRepository(SchoolYear::class)->find($schoolYearId);
            $currentSchool = $entityManager->getRepository(School::class)->find($schoolId);
        }

        $specialities = $specialityRepository->getSpecialitiesForSchoolAndYear($schoolId, $schoolYearId);

        // Teachers (without admin/dean access) only see specialities of the classes they are assigned to
        if (
            $currentUserService->hasTeacherAccess()
            && !$currentUserService->hasAdminAccess()
            && !$currentUserService->hasDeanAccess()
        ) {
            $user = $this->getUser();
            $specialities = array_values(array_filter(
                $specialities,
                static function (Speciality $speciality) use ($user): bool {
                    foreach ($speciality->getClass() as $classe) {
                        if ($classe->getUsers()->contains($user)) {
                            return true;
                        }
                    }
                    return false;
                },
            ));
        }

        return $this->render('speciality/index.html.twig', [
            'specialities' => $specialities,
            'currentSchoolYear' => $currentSchoolYear,
            'current_school' => $currentSchool,
        ]);
    }

    #[Route('/new', name: 'app_speciality_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $speciality = new Speciality();
        
        $session = $request->getSession();
        $schoolId = $session->get('current_school_id');
        $currentSchool = $entityManager->getRepository(School::class)->find($schoolId);
        
        $form = $this->createForm(SpecialityForm::class, $speciality, [
            'school_id' => $schoolId
        ]);
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($speciality);
            $entityManager->flush();

            $this->addFlash('success','Specialité créée avec succès');

            return $this->redirectToRoute('app_speciality_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('speciality/new.html.twig', [
            'speciality' => $speciality,
            'form' => $form,
            'current_school' => $currentSchool,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_speciality_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Speciality $speciality, EntityManagerInterface $entityManager): Response
    {
        if ($this->getUser() == null) {
            return $this->redirectToRoute('app_login');
        }
        $session = $request->getSession();
        $schoolId = $session->get('current_school_id');
        $currentSchool = $entityManager->getRepository(School::class)->find($schoolId);
        
        $form = $this->createForm(SpecialityForm::class, $speciality);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success','Specialité modifiée avec succès');

            return $this->redirectToRoute('app_speciality_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('speciality/edit.html.twig', [
            'speciality' => $speciality,
            'form' => $form,
            'current_school' => $currentSchool,
        ]);
    }

    #[Route('/{id}/{levelId}', name: 'app_speciality_show', methods: ['GET'])]
    public function show(
        $id, 
        $levelId, 
        Speciality $speciality, 
        EntityManagerInterface $entityManager,
        Request $request,
        TermRepository $termRepository
    ): Response
    {
        if ($this->getUser() == null) {
            return $this->redirectToRoute('app_login');
        }

        $session = $request->getSession();
        $schoolYearId = $session->get('school_year_id');
        $schoolId = $session->get('current_school_id');
        $currentSchoolYear = null; 
        if ($schoolYearId) {
            $currentSchoolYear = $entityManager->getRepository(SchoolYear::class)->find($schoolYearId);
            $currentSchool = $entityManager->getRepository(School::class)->find($schoolId);
        }

        $specialityId = $entityManager->getRepository(Speciality::class)->find($id);
        $level = $entityManager->getRepository(Level::class)->find($levelId);
        $class = $entityManager->getRepository(Speciality::class)->find($id)->getClass();
        if (!$specialityId) {
            $this->addFlash('error', 'The class you are trying to access does not exist.');
            return $this->redirectToRoute('app_classe_index', [], Response::HTTP_SEE_OTHER);
        }
        $students = $entityManager->getRepository(Student::class)->findBy(['speciality' => $specialityId], ['studentName' => 'ASC']);
        if (count($students) === 0) {
            $this->addFlash('info', 'No students are enrolled in this class yet.');
        }
        $terms = $termRepository->getTermsForSchoolAndYear($schoolId, $schoolYearId);

        return $this->render('speciality/show.html.twig', [
            'speciality' => $speciality,
            'students' => $students,
            'terms' => $terms,
            'class' => $class,
            'levelId' => $levelId,
            'current_school' => $currentSchool,
            'currentSchoolYear' => $currentSchoolYear
        ]);
    }

    #[Route('/{id}', name: 'app_speciality_delete', methods: ['POST'])]
    public function delete(Request $request, Speciality $speciality, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $speciality->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($speciality);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_speciality_index', [], Response::HTTP_SEE_OTHER);
    }
}
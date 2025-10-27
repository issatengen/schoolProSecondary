<?php

namespace App\Controller;

use App\Entity\Student;
use App\Entity\Subject;
use App\Entity\Sequence;
use App\Entity\Speciality;
use App\Entity\Mark;
use App\Form\StudentForm;
use App\Repository\StudentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/student')]
final class StudentController extends AbstractController
{
    #[Route(name: 'app_student_index', methods: ['GET'])]
    public function index(StudentRepository $studentRepository): Response
    {
        return $this->render('student/index.html.twig', [
            'students' => $studentRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_student_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $student = new Student();
        $form = $this->createForm(StudentForm::class, $student);
        $form->handleRequest($request);
        $specialities = $entityManager->getRepository(Speciality::class)->findAll();

        if ($form->isSubmitted() && $form->isValid()) {

            // Generate and set matricule
            $matricule = 'PS'.date('Y') . strtoupper(bin2hex(random_bytes(4))); 
            $student->setMatricule($matricule);
            $entityManager->persist($student);
            $entityManager->flush();
            if($entityManager->flush() === null){
                $this->addFlash('success', 'The student has been created successfully.');
            }else{
                $this->addFlash('error', 'There was an error creating the student. Please try again.');
            }

            return $this->redirectToRoute('app_student_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('student/new.html.twig', [
            'student' => $student,
            'form' => $form,
            'specialities' => $specialities,
        ]);
    }

    #[Route('/{id}', name: 'app_student_show', methods: ['GET'])]
    public function show(Student $student, EntityManagerInterface $entityManager): Response
    {
        // Get all subjects for this student (adjust as needed for your schema)
        $subjects = $entityManager->getRepository(Subject::class)->findAll();

        // Prepare data: for each subject, get marks for SQC1 and SQC2
        $marksData = [];
        foreach ($subjects as $subject) {
            $markSQC1 = $entityManager->getRepository(Mark::class)->findOneBy([
                'student' => $student,
                'subject' => $subject,
                'sequence' => $entityManager->getRepository(Sequence::class)->findOneBy(['sequenceCode' => 'SQC1'])
            ]);
            $markSQC2 = $entityManager->getRepository(Mark::class)->findOneBy([
                'student' => $student,
                'subject' => $subject,
                'sequence' => $entityManager->getRepository(Sequence::class)->findOneBy(['sequenceCode' => 'SQC2'])
            ]);
            $marksData[] = [
                'subject' => $subject,
                'markSQC1' => $markSQC1,
                'markSQC2' => $markSQC2,
            ];
        }

        return $this->render('student/show.html.twig', [
            'student' => $student,
            'marksData' => $marksData,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_student_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Student $student, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(StudentForm::class, $student);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            if($entityManager->flush() === null){
                $this->addFlash('success', 'The student has been updated successfully.');
            }else{
                $this->addFlash('error', 'There was an error updating the student. Please try again.');
            }

            return $this->redirectToRoute('app_student_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('student/edit.html.twig', [
            'student' => $student,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_student_delete', methods: ['POST'])]
    public function delete(Request $request, Student $student, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$student->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($student);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_student_index', [], Response::HTTP_SEE_OTHER);
    }
}

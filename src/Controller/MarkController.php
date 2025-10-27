<?php

namespace App\Controller;

use App\Entity\Mark;
use App\Entity\Student;
use App\Form\MarkForm;
use App\Repository\MarkRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/mark')]
final class MarkController extends AbstractController
{
    #[Route(name: 'app_mark_index', methods: ['GET'])]
    public function index(MarkRepository $markRepository): Response
    {
        return $this->render('mark/index.html.twig', [
            'marks' => $markRepository->findAll(),
        ]);
    }

    #[Route('/new/{student}', name: 'app_mark_new', methods: ['GET', 'POST'])]
    public function new($student, Request $request, EntityManagerInterface $entityManager): Response
    {
        $mark = new Mark();
        $form = $this->createForm(MarkForm::class, $mark);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $mark->setDate(new \DateTime(date('Y-m-d H:i:s')));
            $stud = $entityManager->getRepository(Student::class)->find($student);
            if (!$stud) {
                throw $this->createNotFoundException('No student found for id '.$student);
            }
            $mark->setStudent($stud);


            $entityManager->persist($mark);
            if($entityManager->flush() === null){
                $this->addFlash('success', 'The mark has been created successfully.');
            }else{
                $this->addFlash('error', 'There was an error creating the mark. Please try again.');
            }

            return $this->redirectToRoute('app_mark_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('mark/new.html.twig', [
            'mark' => $mark,
            'form' => $form,
            'student' => $entityManager->getRepository(Student::class)->find($student),
        ]);
    }

    #[Route('/{id}', name: 'app_mark_show', methods: ['GET'])]
    public function show(Mark $mark): Response
    {
        return $this->render('mark/show.html.twig', [
            'mark' => $mark,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_mark_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Mark $mark, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(MarkForm::class, $mark);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            if($entityManager->flush() === null){
                $this->addFlash('success', 'The mark has been updated successfully.');
            }else{
                $this->addFlash('error', 'There was an error updating the mark. Please try again.');
            }
            return $this->redirectToRoute('app_mark_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('mark/edit.html.twig', [
            'mark' => $mark,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_mark_delete', methods: ['POST'])]
    public function delete(Request $request, Mark $mark, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$mark->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($mark);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_mark_index', [], Response::HTTP_SEE_OTHER);
    }
}

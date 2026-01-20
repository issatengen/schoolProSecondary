<?php

namespace App\Controller;

use App\Entity\Mark;
use App\Entity\Student;
use App\Form\MarkForm;
use App\Entity\Classe;
use App\Form\BulkMarksFormType;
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
    public function index(MarkRepository $markRepository, EntityManagerInterface $entityManager): Response
    {
        if($this->getUser() == null){
            return $this->redirectToRoute('app_login');
        }
        return $this->render('mark/index.html.twig', [
            'marks' => $markRepository->findAll(),
            'classes' => $entityManager->getRepository(Classe::class)->findAll(),
        ]);
    }

    #[Route('/new/{student}', name: 'app_mark_new', methods: ['GET', 'POST'])]
    public function new($student, Request $request, EntityManagerInterface $entityManager): Response
    {
        $mark = new Mark();
        $form = $this->createForm(MarkForm::class, $mark, [
            'user' => $this->getUser(),
            'show_all_subjects' => $this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_SUPERADMIN'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $mark->setDate(new \DateTime(date('Y-m-d H:i:s')));
            $stud = $entityManager->getRepository(Student::class)->find($student);
            if (!$stud) {
                throw $this->createNotFoundException('No student found for id '.$student);
            }
            $mark->setStudent($stud);
            $mark->setUser($this->getUser());


            $entityManager->persist($mark);
            try {
                $entityManager->flush();
                $this->addFlash('success', sprintf('The mark for the student %s has been created successfully.', $stud->getstudentName()));
            } catch (\Exception $e) {
                $this->addFlash('error', 'There was an error creating the mark. Please try again.'. $e->getMessage());
            }

            return $this->redirectToRoute('app_mark_index', [], Response::HTTP_SEE_OTHER);
        }

        $coefSubject = [
            'sixieme' => [
                'MATH' => 3,
                'FR' => 3,
                'ANG' => 3,
                'HIST/GEO' => 2,
                'ECM' => 2,
                'INFO' => 2,
                'EPS' => 2,
                'TM' => 4,
                'SVT' => 2
            ],
            'cinqieme' => [
                'MATH' => 3,
                'FR' => 3,
                'ANG' => 3,
                'HIST/GEO' => 2,
                'ECM' => 2,
                'INFO' => 2,
                'EPS' => 2,
                'TM' => 2,
                'SVT' => 2
            ],
            'quatrieme' => [
                'MATH' => 4,
                'FR' => 4,
                'ANG' => 3,
                'HIST/GEO' => 2,
                'ECM' => 2,
                'INFO' => 2,
                'EPS' => 2,
                'TM' => 2,
                'SVT' => 2
            ],
            'TROISIEME' => [
                'MATH' => 4,
                'FR' => 4,
                'ANG/GEO' => 3,
                'HIST' => 2,
                'ECM' => 2,
                'INFO' => 2,
                'EPS' => 2,
                'TM' => 2,
                'SVT' => 2,
                'ESP/ALL' => 2,
                'PCT' => 3
            ],
            'SECONDE' => [
                'MATH' => [
                    'a' => 2,
                    'c' => 4
                ],
                'FR' => 3,
                'ANG' => [
                    'a' => 4,
                    'c' => 3
                ],
                'HIST' => 2,
                'ECM' => 2,
                'INFO' => 2,
                'EPS' => 2,
                'TM' => 2,
                'SVT' => 3,
                'PHY' => 2,
                'CHI' => 2
            ],
            'PREMIERE' => [
                'MATH' => [
                    'a' => 2,
                    'c' => 6,
                    'd' => 4
                ],
                'FR' => [
                    'a' => 5,
                    'c' => 3,
                    'd' => 3
                ],
                'ANG' => 3,
                'HIST' => 2,
                'ECM' => 3,
                'INFO' => 3,
                'EPS' => 1,
                'TM' => 6,
                'SVT' => [
                    'a' => 2,
                    'c' => 3,
                    'd' => 6
                ],
                'PHY' => 2,
                'CHI' => 2
            ],
            'TERMINALE' => [
                'MATH' => [
                    'a' => 2,
                    'c' => 7,
                    'd' => 4
                ],
                'FR' => [
                    'a' => 5,
                    'c' => 3,
                    'd' => 3
                ],
                'ANG' => 3,
                'HIST' => 2,
                'ECM' => 3,
                'INFO' => 3,
                'EPS' => 1,
                'TM' => 6,
                'SVT' => [
                    'a' => 2,
                    'c' => 3,
                    'd' => 6
                ],
                'PHY' => 2,
                'CHI' => 2
            ]
        ];
        $uniqueSubjects = ['MATH', 'FR', 'ANG', 'HIST/GEO', 'ECM', 'INFO', 'EPS', 'TM', 'SVT', 'ANG/GEO', 'HIST', 'ESP/ALL', 'PCT', 'PHY', 'CHI'];

        return $this->render('mark/new.html.twig', [
            'mark' => $mark,
            'form' => $form,
            'coefSubject' => $coefSubject,
            'subjects' => $uniqueSubjects,
            'student' => $entityManager->getRepository(Student::class)->find($student),
        ]);
    }
    #[Route('/newMarks/{newMarks}', name: 'app_mark_classe_new', methods: ['GET', 'POST'])]
    public function newMarks($newMarks, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(BulkMarksFormType::class, null, [
            'user' => $this->getUser(),
            'show_all_subjects' => $this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_SUPERADMIN'),
        ]);
        $form->handleRequest($request);

        $studentsClass = $entityManager->getRepository(Student::class)->findBy(['classe' => $newMarks]);
        $classe = $entityManager->getRepository(Classe::class)->find($newMarks);

        if ($form->isSubmitted() && $form->isValid()) {
            $postedMarks = $request->request->all()['marks'] ?? [];
            
            $sequence = $form->get('sequence')->getData();
            $subject = $form->get('subject')->getData();
            $user = $this->getUser();
            $credit = $form->get('credit')->getData();

            $created = 0;
            foreach ($studentsClass as $student) {
                $studentId = $student->getId();
                $value = $postedMarks[$studentId] ?? null;
                
                if ($value === null || $value === '') {
                    continue;
                }

                // Validate and sanitize the mark value
                $value = (float) $value;
                if ($value < 0 || $value > 20) {
                    $this->addFlash('warning', "Mark for {$student->getStudentName()} is out of range (0-20). Skipped.");
                    continue;
                }

                $mark = new Mark();
                $mark->setDate(new \DateTime());
                $mark->setStudent($student);
                $mark->setValue($value);
                $mark->setSequence($sequence);
                $mark->setSubject($subject);
                $mark->setUser($user);
                $mark->setCredit($credit);

                $entityManager->persist($mark);
                $created++;
            }

            try {
                if ($created > 0) {
                    $entityManager->flush();
                    $this->addFlash('success', sprintf('%d marks have been created successfully by %s.', $created, $this->getUser()->getUserName()));
                    return $this->redirectToRoute('app_mark_index', [], Response::HTTP_SEE_OTHER);
                } else {
                    $this->addFlash('warning', 'No valid marks were provided.');
                }
            } catch (\Exception $e) {
                $this->addFlash('error', 'There was an error saving marks: ' . $e->getMessage());
            }
        } elseif ($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('error', 'Please correct the errors in the form.');
        }

        return $this->render('mark/newMarks.html.twig', [
            'form' => $form->createView(),
            'students' => $studentsClass,
            'classe' => $classe,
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
        $form = $this->createForm(MarkForm::class, $mark, [
            'user' => $this->getUser(),
            'show_all_subjects' => $this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_SUPERADMIN'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $entityManager->flush();
                $this->addFlash('success', 'The mark has been updated successfully.');
            } catch (\Exception $e) {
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

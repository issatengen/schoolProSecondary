<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserForm;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/user')]
final class UserController extends AbstractController
{
    
    #[Route(name: 'app_user_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        if($this->getUser() == null){
            return $this->redirectToRoute('app_login');
        }
        // Determine current user's roles in a safe way. The User entity exposes getRoles()
        $currentUser = $this->getUser();
        $roles = [];
        if (method_exists($currentUser, 'getRoles')) {
            $roles = $currentUser->getRoles();
        }

        // Accept both raw codes (e.g. 'ADMIN') or Symfony-style (e.g. 'ROLE_ADMIN')
        $allowed = ['ADMIN', 'SUPERADMIN', 'ROLE_ADMIN', 'ROLE_SUPERADMIN'];
        $hasAccess = (bool) array_intersect($roles, $allowed);
        if (!$hasAccess) {
            $this->addFlash('error', 'You do not have permission to access this page.');
            return $this->redirectToRoute('app_dashboard');
        }
        $userSchool = $this->getUser()->getSchool()->first();
        if (!$userSchool) {
            return $this->render('user/index.html.twig', [
                'users' => [], // No school? No users to show.
            ]);
        }

        // 3. Use the custom repository method
        return $this->render('user/index.html.twig', [
            'users' => $userRepository->findBySchool($userSchool), 
        ]);
    }

    public function allUserOrderedBySchool(UserRepository $userRepository): Response
    {
        $allowed ='SUPERADMIN';
        $roles = $this->getUser()->getRoles();
        if (!in_array($allowed, $roles)) {
            $this->addFlash('error', 'You do not have permission to access this page.');
            return $this->redirectToRoute('/');
        }
        $users = $userRepository->findBy([], ['school' => 'ASC']);

        return $this->render('user/index.html.twig', [
            'users' => $users,
        ]);
    }

    #[Route('/new', name: 'app_user_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = new User();
        $form = $this->createForm(UserForm::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $password = $user->getPassword();
            $user->setPassword(password_hash($password, PASSWORD_DEFAULT));
            $entityManager->persist($user);
            if( $entityManager->flush() === null){
                $this->addFlash('success', 'The user has been created successfully.');
                
                return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
                
            }else{
                $this->addFlash('error', 'There was an error creating the user. Please try again.');
                return $this->redirectToRoute('app_user_new', [], Response::HTTP_SEE_OTHER);
            }

        }

        return $this->render('user/new.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_user_show', methods: ['GET'])]
    public function show(User $user): Response
    {
        return $this->render('user/show.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_user_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(UserForm::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            if( $entityManager->flush() === null){
                $this->addFlash('success', 'The user has been updated successfully.');
            }else{
                $this->addFlash('error', 'There was an error updating the user. Please try again.');
                return $this->redirectToRoute('app_user_edit', ['id' => $user->getId()], Response::HTTP_SEE_OTHER);
            }

            return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('user/edit.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_user_delete', methods: ['POST'])]
    public function delete(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$user->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($user);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
    }
}

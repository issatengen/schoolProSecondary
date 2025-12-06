<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();

        // last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        $this->redirectToRoute('app_login');
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    #[Route(path: '/debug-csrf', name: 'app_debug_csrf')]
    public function debugCsrf(CsrfTokenManagerInterface $csrfManager, RequestStack $requestStack): JsonResponse
    {
        $token = $csrfManager->getToken('authenticate')->getValue();
        $request = $requestStack->getCurrentRequest();
        $session = $request ? $request->getSession() : null;
        $sessionId = $session ? $session->getId() : null;
        $attributes = [];
        if ($session) {
            foreach ($session->all() as $k => $v) {
                $attributes[$k] = is_scalar($v) || is_null($v) ? $v : gettype($v);
            }
        }

        return new JsonResponse([
            'server_token' => $token,
            'session_id' => $sessionId,
            'session_attributes' => $attributes,
        ]);
    }
}

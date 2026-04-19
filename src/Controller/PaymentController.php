<?php

namespace App\Controller;

use App\Entity\Payment;
use App\Form\PaymentForm;
use App\Repository\PaymentRepository;
use App\Entity\Registration;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/payment')]
final class PaymentController extends AbstractController
{
    #[Route(name: 'app_payment_index', methods: ['GET'])]
    public function index(PaymentRepository $paymentRepository): Response
    {
        return $this->render('payment/index.html.twig', [
            'payments' => $paymentRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_payment_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $payment = new Payment();
        $form = $this->createForm(PaymentForm::class, $payment);
        $form->handleRequest($request);

        $registration = $request->request->get('registration');
        if ($registration) {
            $registrationEntity = $entityManager->getRepository(Registration::class)->find($registration);
            if ($registrationEntity) {
                $payment->addRegistration($registrationEntity);
            }
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($payment);
            $entityManager->flush();

            return $this->redirectToRoute('app_payment_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('payment/new.html.twig', [
            'payment' => $payment,
            'form' => $form,
            'registrations' => $entityManager->getRepository(Registration::class)->findAll(),
        ]);
    }

    #[Route('/{id}', name: 'app_payment_show', methods: ['GET'])]
    public function show(Payment $payment): Response
    {
        return $this->render('payment/show.html.twig', [
            'payment' => $payment,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_payment_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Payment $payment, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(PaymentForm::class, $payment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_payment_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('payment/edit.html.twig', [
            'payment' => $payment,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_payment_delete', methods: ['POST'])]
    public function delete(Request $request, Payment $payment, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$payment->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($payment);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_payment_index', [], Response::HTTP_SEE_OTHER);
    }
    #[Route('/view/{id}', name: 'app_payment_view', methods: ['GET'])]
    public function view($id, EntityManagerInterface $entityManager, Request $request): Response
    {
        $registrationId = $entityManager->getRepository(Registration::class)->find($id);
        
        if (!$registrationId) {
            throw $this->createNotFoundException('Registration not found');
        }
        
        $payments = $entityManager->createQuery('
            SELECT p FROM App\Entity\Payment p 
            JOIN p.registration r 
            WHERE r.id = :registrationId
        ')
            ->setParameter('registrationId', $registrationId->getId())
            ->getResult();
            
        $queryTotalPaid = $entityManager->createQuery('
            SELECT SUM(p.amount) 
            FROM App\Entity\Payment p 
            JOIN p.registration r 
            WHERE r.id = :registrationId
        ')
            ->setParameter('registrationId', $registrationId->getId())
            ->getSingleScalarResult();
            
        $totalPaid = $queryTotalPaid ? (float)$queryTotalPaid : 0;

        $schoolFees = $entityManager->createQuery('
            SELECT SUM(sc.fees) 
            FROM App\Entity\SpecialityClasse sc 
            JOIN sc.classe c
            JOIN c.students s
            JOIN s.registrations r
            WHERE r.id = :registrationId
        ')
            ->setParameter('registrationId', $registrationId->getId())
            ->getSingleScalarResult();

        $schoolFees = $schoolFees ? (int)$schoolFees : 0;

        return $this->render('payment/view.html.twig', [
            'payments' => $payments,
            'totalPaid' => $totalPaid,
            'registration' => $registrationId,
            'schoolFees' => $schoolFees,
            'balance' => $schoolFees - $totalPaid,
        ]);
    }
    #[Route('/new/{id}', name: 'app_payment_newPayment', methods: ['GET', 'POST'])]
    public function newPayment(Request $request, EntityManagerInterface $entityManager, $id): Response
    {
        $registration = $entityManager->getRepository(Registration::class)->find($id);

        if (!$registration) {
            throw $this->createNotFoundException('Registration not found');
        }

        $payment = new Payment();
        $form = $this->createForm(PaymentForm::class, $payment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $payment->addRegistration($registration);
            $entityManager->persist($payment);
            $entityManager->flush();

            return $this->redirectToRoute('app_payment_index', [], Response::HTTP_SEE_OTHER);
            return $this->addFlash('success', 'Payment created successfully!');
        }

        return $this->render('payment/newPayment.html.twig', [
            'payment' => $payment,
            'form' => $form,
            'registration' => $registration,
        ]);

    }
}

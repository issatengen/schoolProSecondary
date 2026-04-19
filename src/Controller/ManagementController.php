<?php

namespace App\Controller;

use App\Repository\DeductionRepository;
use App\Repository\InstallmentRepository;
use App\Repository\PaymentRepository;
use App\Repository\SpecialityClasseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ManagementController extends AbstractController
{
    #[Route('/management', name: 'app_management')]
    public function index(
        SpecialityClasseRepository $specialityClasseRepository,
        PaymentRepository $paymentRepository,
        DeductionRepository $deductionRepository,
        InstallmentRepository $installmentRepository,
    ): Response
    {
        $schoolFees = $specialityClasseRepository->findAll();
        $payments = $paymentRepository->findAll();
        $deductions = $deductionRepository->findAll();
        $installments = $installmentRepository->findAll();

        $schoolFeesTotal = array_sum(array_map(static fn($item) => $item->getFees() ?? 0, $schoolFees));
        $paymentsTotal = array_sum(array_map(static fn($item) => $item->getAmount() ?? 0, $payments));
        $deductionsTotal = array_sum(array_map(static fn($item) => $item->getAmount() ?? 0, $deductions));

        return $this->render('management/index.html.twig', [
            'controller_name' => 'ManagementController',
            'schoolFeesCount' => count($schoolFees),
            'schoolFeesTotal' => $schoolFeesTotal,
            'paymentsCount' => count($payments),
            'paymentsTotal' => $paymentsTotal,
            'deductionsCount' => count($deductions),
            'deductionsTotal' => $deductionsTotal,
            'installmentsCount' => count($installments),
        ]);
    }
}

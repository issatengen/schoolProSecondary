<?php

namespace App\Controller;

use App\Entity\Classe;
use App\Entity\Student;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\Persistence\ManagerRegistry;

final class DashboardController extends AbstractController
{
    #[Route('/', name: '/')]
    public function index(ManagerRegistry $doctrine): Response
    {
        if($this->getUser() == null){
            return $this->redirectToRoute('app_login');
        }
        // gather basic counts
        $em = $doctrine->getManager();
        $studentRepo = $em->getRepository(\App\Entity\Student::class);
        $classeRepo = $em->getRepository(\App\Entity\Classe::class);
        $subjectRepo = $em->getRepository(\App\Entity\Subject::class);
        $markRepo = $em->getRepository(\App\Entity\Mark::class);
        $userRepo = $em->getRepository(\App\Entity\User::class);
        $students = $em->getRepository(Student::class)->findAll();

        $totalStudents = $studentRepo->count([]);
        $totalClasses = $classeRepo->count([]);
        $totalSubjects = $subjectRepo->count([]);
        $totalUsers = $userRepo->count([]);

        // recent students (last 6)
        $recentStudents = $studentRepo->findBy([], ['id' => 'DESC'], 6);

        // compute top 5 students overall (weighted average across subjects)
        $allStudents = $studentRepo->findAll();
        $studentAverages = [];
        foreach ($allStudents as $student) {
            $marks = $markRepo->findBy(['student' => $student]);
            $subjectsAgg = [];
            foreach ($marks as $m) {
                $sId = $m->getSubject()->getId();
                if (!isset($subjectsAgg[$sId])) {
                    $subjectsAgg[$sId] = ['coef' => $m->getSubject()->getCoefficient(), 's1' => null, 's2' => null];
                }
                $seq = $m->getSequence()->getSequenceCode();
                if ($seq === 'SQC1') $subjectsAgg[$sId]['s1'] = $m->getValue();
                if ($seq === 'SQC2') $subjectsAgg[$sId]['s2'] = $m->getValue();
            }
            $weightedSum = 0; $totalCoef = 0;
            foreach ($subjectsAgg as $sub) {
                if ($sub['s1'] !== null || $sub['s2'] !== null) {
                    $v1 = $sub['s1'] ?? 0; $v2 = $sub['s2'] ?? 0;
                    $avg = ($v1 + $v2) / 2;
                    $weightedSum += $avg * $sub['coef'];
                    $totalCoef += $sub['coef'];
                }
            }
            $finalAvg = $totalCoef > 0 ? ($weightedSum / $totalCoef) : 0;
            $studentAverages[$student->getId()] = ['avg' => $finalAvg, 'student' => $student];
        }
        uasort($studentAverages, function($a, $b){ return $b['avg'] <=> $a['avg']; });
        $topStudents = array_slice($studentAverages, 0, 5);

        // per-subject top performers (top 3 per subject)
        $subjects = $subjectRepo->findAll();
        $subjectRanks = [];
        foreach ($subjects as $subject) {
            $marks = $markRepo->findBy(['subject' => $subject]);
            $byStudent = [];
            foreach ($marks as $m) {
                $sid = $m->getStudent()->getId();
                if (!isset($byStudent[$sid])) $byStudent[$sid] = ['s1' => null, 's2' => null, 'student' => $m->getStudent()];
                $seq = $m->getSequence()->getSequenceCode();
                if ($seq === 'SQC1') $byStudent[$sid]['s1'] = $m->getValue();
                if ($seq === 'SQC2') $byStudent[$sid]['s2'] = $m->getValue();
            }
            // compute avg per student for this subject
            $perf = [];
            foreach ($byStudent as $sid => $data) {
                $v1 = $data['s1'] ?? 0; $v2 = $data['s2'] ?? 0;
                // if both null skip
                if ($data['s1'] === null && $data['s2'] === null) continue;
                $avg = ($v1 + $v2) / 2;
                $perf[$sid] = ['avg' => $avg, 'student' => $data['student']];
            }
            arsort($perf);
            $subjectRanks[$subject->getSubjectLabel()] = array_slice($perf, 0, 3);
        }

        return $this->render('dashboard/index.html.twig', [
            'controller_name' => 'DashboardController',
            'totalStudents' => $totalStudents,
            'totalClasses' => $totalClasses,
            'totalSubjects' => $totalSubjects,
            'totalUsers' => $totalUsers,
            'recentStudents' => $recentStudents,
            'topStudents' => $topStudents,
            'subjectRanks' => $subjectRanks,
            'students' => $students,
        ]);
    }
    #[Route('/contact', name: 'app_contact', methods: ['GET'])]
    public function contact(EntityManagerInterface $entityManager): Response
    {
        return $this->render('dashboard/contact.html.twig', []);
    }
}

<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Don;
use App\Entity\Donateur;
use App\Entity\Cause;
use App\Repository\DonRepository;
use App\Repository\DonateurRepository;
use App\Repository\CauseRepository;

final class Controller extends AbstractController
{
    #[Route('/home', name: 'app_home')]
    public function index(
        Request $request,
        DonRepository $donRepository,
        CauseRepository $causeRepository
    ): Response {
        $search = $request->query->get('search', '');
        $causeFilter = $request->query->get('cause', '');
        $modeFilter = $request->query->get('mode', '');
        $moisFilter = $request->query->get('mois', '');

        $allDons = $donRepository->findAll();
        $causes = $causeRepository->findAll();

        $dons = array_filter($allDons, function ($don) use ($search, $causeFilter, $modeFilter, $moisFilter) {
            if ($search !== '') {
                $fullName = strtolower($don->getDonateur()->getNom() . ' ' . $don->getDonateur()->getPrenom());
                if (strpos($fullName, strtolower($search)) === false) {
                    return false;
                }
            }
            if ($causeFilter !== '' && $don->getCause()->getId() != $causeFilter) {
                return false;
            }
            if ($modeFilter !== '' && $don->getModePaiement() !== $modeFilter) {
                return false;
            }
            if ($moisFilter !== '' && $don->getDate()->format('Y-m') !== $moisFilter) {
                return false;
            }
            return true;
        });

        $statsCauses = [];
        foreach ($causes as $c) {
            $total = 0;
            foreach ($allDons as $d) {
                if ($d->getCause()->getId() === $c->getId()) {
                    $total += $d->getMontant();
                }
            }
            $pourcentage = $c->getObjectifFinancier() > 0
                ? min(100, round(($total / $c->getObjectifFinancier()) * 100))
                : 0;

            $statsCauses[] = [
                'cause' => $c,
                'total' => $total,
                'pourcentage' => $pourcentage,
            ];
        }

        return $this->render('home.html.twig', [
            'dons' => $dons,
            'causes' => $causes,
            'statsCauses' => $statsCauses,
            'search' => $search,
            'causeFilter' => $causeFilter,
            'modeFilter' => $modeFilter,
            'moisFilter' => $moisFilter,
        ]);
    }

    #[Route('/ajout', name: 'app_ajout')]
    public function ajout(DonateurRepository $donateurRepo, CauseRepository $causeRepo): Response
    {
        return $this->render('ajout.html.twig', [
            'donateurs' => $donateurRepo->findAll(),
            'causes' => $causeRepo->findAll(),
        ]);
    }

    #[Route('/ajoutDon', name: 'app_ajoutDon')]
    public function ajoutDon(EntityManagerInterface $entityManager, Request $request): Response
    {
        $donateurId = $request->request->get('donateur');
        $causeId = $request->request->get('cause');
        $montant = $request->request->get('montant');
        $dateStr = $request->request->get('date');
        $modePaiement = $request->request->get('mode_paiement');

        $donateur = $entityManager->getRepository(Donateur::class)->find($donateurId);
        $cause = $entityManager->getRepository(Cause::class)->find($causeId);

        $don = new Don();
        $don->setDonateur($donateur);
        $don->setCause($cause);
        $don->setMontant((float) $montant);
        $don->setDate(new \DateTime($dateStr));
        $don->setModePaiement($modePaiement);

        $entityManager->persist($don);
        $entityManager->flush();

        return $this->redirectToRoute('app_home');
    }

    #[Route('/modifier/{id}', name: 'app_modifier')]
    public function modifier(
        int $id,
        DonRepository $donRepository,
        DonateurRepository $donateurRepo,
        CauseRepository $causeRepo
    ): Response {
        $don = $donRepository->find($id);
        return $this->render('modifier.html.twig', [
            'don' => $don,
            'donateurs' => $donateurRepo->findAll(),
            'causes' => $causeRepo->findAll(),
        ]);
    }

    #[Route('/modifierDon', name: 'app_modifierDon')]
    public function modifierDon(EntityManagerInterface $entityManager, Request $request): Response
    {
        $id = $request->request->get('id');
        $don = $entityManager->getRepository(Don::class)->find($id);

        $donateurId = $request->request->get('donateur');
        $causeId = $request->request->get('cause');
        $montant = $request->request->get('montant');
        $dateStr = $request->request->get('date');
        $modePaiement = $request->request->get('mode_paiement');

        $don->setDonateur($entityManager->getRepository(Donateur::class)->find($donateurId));
        $don->setCause($entityManager->getRepository(Cause::class)->find($causeId));
        $don->setMontant((float) $montant);
        $don->setDate(new \DateTime($dateStr));
        $don->setModePaiement($modePaiement);

        $entityManager->flush();

        return $this->redirect('/home');
    }

    #[Route('/supprimer/{id}', name: 'app_supprimer')]
    public function supprimer(int $id, EntityManagerInterface $entityManager): Response
    {
        $don = $entityManager->getRepository(Don::class)->find($id);
        if ($don) {
            $entityManager->remove($don);
            $entityManager->flush();
        }

        return $this->redirect('/home');
    }

    #[Route('/ajoutDonateur', name: 'app_ajoutDonateur')]
    public function ajoutDonateur(EntityManagerInterface $entityManager, Request $request): Response
    {
        if ($request->isMethod('POST')) {
            $donateur = new Donateur();
            $donateur->setNom($request->request->get('nom'));
            $donateur->setPrenom($request->request->get('prenom'));
            $donateur->setEmail($request->request->get('email'));
            $donateur->setAdresse($request->request->get('adresse'));

            $entityManager->persist($donateur);
            $entityManager->flush();

            return $this->redirectToRoute('app_ajout');
        }

        return $this->render('ajout_donateur.html.twig');
    }

    #[Route('/ajoutCause', name: 'app_ajoutCause')]
    public function ajoutCause(EntityManagerInterface $entityManager, Request $request): Response
    {
        if ($request->isMethod('POST')) {
            $cause = new Cause();
            $cause->setTitreProjet($request->request->get('titre_projet'));
            $cause->setObjectifFinancier((float) $request->request->get('objectif_financier'));
            $cause->setDescription($request->request->get('description'));

            $entityManager->persist($cause);
            $entityManager->flush();

            return $this->redirectToRoute('app_home');
        }

        return $this->render('ajout_cause.html.twig');
    }
}
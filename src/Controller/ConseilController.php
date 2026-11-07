<?php

namespace App\Controller;

use App\Repository\ConseilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class ConseilController extends AbstractController
{
    #[Route('/conseil/', name: 'app_conseil_index', methods: ['GET'])]
    #[Route('/conseil/{mois}', name: 'app_conseil_mois', methods: ['GET'])]
    public function index(
        ConseilRepository $conseilRepository,
        ?string $mois = null,
    ): JsonResponse {
        if ($mois === null) {
            $numeroMois = (int) date('n');
        } else {
            if (!ctype_digit($mois) || (int) $mois < 1 || (int) $mois > 12) {
                return $this->json(
                    ['message' => 'Le mois doit être un entier compris entre 1 et 12.'],
                    400,
                );
            }

            $numeroMois = (int) $mois;
        }

        $conseils = $conseilRepository->findByMois($numeroMois);

        $donnees = [];

        foreach ($conseils as $conseil) {
            $mois = [];

            foreach ($conseil->getMois() as $moisAssocie) {
                $mois[] = $moisAssocie->getNumero();
            }

            sort($mois);

            $donnees[] = [
                'id' => $conseil->getId(),
                'contenu' => $conseil->getContenu(),
                'mois' => $mois,
            ];
        }

        return $this->json($donnees);
    }
}
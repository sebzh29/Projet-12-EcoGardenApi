<?php

namespace App\Controller;

use App\Repository\ConseilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Conseil;
use App\Repository\MoisRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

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

        #[Route('/conseil', name: 'app_conseil_create', methods: ['POST'])]
    public function create(
        Request $request,
        MoisRepository $moisRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        try {
            $data = json_decode($request->getContent(), flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->json(['message' => 'Le JSON est invalide.'], 400);
        }

        if (!$data instanceof \stdClass) {
            return $this->json(['message' => 'Le corps doit être un objet JSON.'], 400);
        }

        $contenu = $data->contenu ?? null;
        $numeros = $data->mois ?? null;

        if (!is_string($contenu) || trim($contenu) === '') {
            return $this->json(['message' => 'Le contenu est obligatoire.'], 400);
        }

        if (!is_array($numeros) || $numeros === []) {
            return $this->json(['message' => 'Indique au moins un mois dans un tableau.'], 400);
        }

        foreach ($numeros as $numero) {
            if (!is_int($numero) || $numero < 1 || $numero > 12) {
                return $this->json(['message' => 'Chaque mois doit être un entier de 1 à 12.'], 400);
            }
        }

        $numeros = array_values(array_unique($numeros));
        sort($numeros);

        $mois = $moisRepository->findBy(['numero' => $numeros]);

        if (count($mois) !== count($numeros)) {
            return $this->json(['message' => 'Le calendrier est incomplet en base.'], 500);
        }

        $conseil = new Conseil();
        $conseil->setContenu(trim($contenu));

        foreach ($mois as $moisAssocie) {
            $conseil->addMoi($moisAssocie);
        }

        $entityManager->persist($conseil);
        $entityManager->flush();

        return $this->json([
            'id' => $conseil->getId(),
            'contenu' => $conseil->getContenu(),
            'mois' => $numeros,
        ], 201);
    }

        #[Route('/conseil/{id}', name: 'app_conseil_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function update(
        int $id,
        Request $request,
        ConseilRepository $conseilRepository,
        MoisRepository $moisRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $conseil = $conseilRepository->find($id);

        if ($conseil === null) {
            return $this->json(['message' => 'Conseil introuvable.'], 404);
        }

        try {
            $data = json_decode($request->getContent(), flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->json(['message' => 'Le JSON est invalide.'], 400);
        }

        if (!$data instanceof \stdClass) {
            return $this->json(['message' => 'Le corps doit être un objet JSON.'], 400);
        }

        $modifieContenu = property_exists($data, 'contenu');
        $modifieMois = property_exists($data, 'mois');

        if (!$modifieContenu && !$modifieMois) {
            return $this->json(['message' => 'Envoie le contenu, les mois ou les deux.'], 400);
        }

        if ($modifieContenu && (!is_string($data->contenu) || trim($data->contenu) === '')) {
            return $this->json(['message' => 'Le contenu doit être un texte non vide.'], 400);
        }

        if ($modifieMois) {
            if (!is_array($data->mois) || $data->mois === []) {
                return $this->json(['message' => 'Indique au moins un mois dans un tableau.'], 400);
            }

            foreach ($data->mois as $numero) {
                if (!is_int($numero) || $numero < 1 || $numero > 12) {
                    return $this->json(['message' => 'Chaque mois doit être un entier de 1 à 12.'], 400);
                }
            }

            $numeros = array_values(array_unique($data->mois));
            $nouveauxMois = $moisRepository->findBy(['numero' => $numeros]);

            if (count($nouveauxMois) !== count($numeros)) {
                return $this->json(['message' => 'Le calendrier est incomplet en base.'], 500);
            }

            foreach ($conseil->getMois()->toArray() as $ancienMois) {
                $conseil->removeMoi($ancienMois);
            }

            foreach ($nouveauxMois as $nouveauMois) {
                $conseil->addMoi($nouveauMois);
            }
        }

        if ($modifieContenu) {
            $conseil->setContenu(trim($data->contenu));
        }

        $entityManager->flush();

        $numeros = [];
        foreach ($conseil->getMois() as $mois) {
            $numeros[] = $mois->getNumero();
        }
        sort($numeros);

        return $this->json([
            'id' => $conseil->getId(),
            'contenu' => $conseil->getContenu(),
            'mois' => $numeros,
        ]);
    }

        #[Route('/conseil/{id}', name: 'app_conseil_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(
        int $id,
        ConseilRepository $conseilRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $conseil = $conseilRepository->find($id);

        if ($conseil === null) {
            return $this->json(['message' => 'Conseil introuvable.'], 404);
        }

        $entityManager->remove($conseil);
        $entityManager->flush();

        return $this->json(['message' => 'Conseil supprimé.'], 200);
    }
            
}
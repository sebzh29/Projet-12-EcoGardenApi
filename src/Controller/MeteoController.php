<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\MeteoService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

final class MeteoController extends AbstractController
{
    #[Route('/meteo', name: 'app_meteo_compte', methods: ['GET'])]
    #[Route('/meteo/{ville}', name: 'app_meteo_ville', methods: ['GET'])]
    public function index(MeteoService $meteoService, ?string $ville = null): JsonResponse
    {
        $user = $this->getUser();
        $ville = trim($ville ?? ($user instanceof User ? ($user->getVille() ?? '') : ''));

        if ($ville === '') {
            return $this->json(['message' => 'Une ville est requise.'], 400);
        }

        try {
            $meteo = $meteoService->pourVille($ville);
        } catch (ExceptionInterface) {
            return $this->json(['message' => 'Le service météo est indisponible.'], 502);
        }

        if ($meteo === null) {
            return $this->json(['message' => 'Ville introuvable.'], 404);
        }

        return $this->json($meteo);
    }
}
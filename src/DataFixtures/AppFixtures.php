<?php

namespace App\DataFixtures;

use App\Entity\Conseil;
use App\Entity\Mois;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // 1. Créer les 12 mois.
        $moisParNumero = [];

        for ($numero = 1; $numero <= 12; $numero++) {
            $mois = new Mois();
            $mois->setNumero($numero);

            $manager->persist($mois);
            $moisParNumero[$numero] = $mois;
        }

        // 2. Créer les comptes de test.
        $comptes = [
            [
                'login' => 'jardinier',
                'password' => 'Jardinier2026!',
                'ville' => 'Quimper',
                'roles' => ['ROLE_USER'],
            ],
            [
                'login' => 'admin',
                'password' => 'Admin2026!',
                'ville' => 'Brest',
                'roles' => ['ROLE_ADMIN'],
            ],
        ];

        foreach ($comptes as $compte) {
            $user = new User();
            $user->setLogin($compte['login']);
            $user->setVille($compte['ville']);
            $user->setRoles($compte['roles']);

            $user->setPassword(
                $this->passwordHasher->hashPassword(
                    $user,
                    $compte['password'],
                ),
            );

            $manager->persist($user);
        }

        // 3. Créer les conseils et les associer aux mois.
        $donneesConseils = [
            [
                'contenu' => 'Protégez les plantes sensibles au gel avec un voile adapté.',
                'mois' => [11, 12, 1, 2],
            ],
            [
                'contenu' => 'Préparez les semis de tomates à l’intérieur, dans un endroit lumineux.',
                'mois' => [2, 3],
            ],
            [
                'contenu' => 'Installez un paillage pour limiter les herbes indésirables et conserver l’humidité du sol.',
                'mois' => [4, 5, 6],
            ],
            [
                'contenu' => 'Arrosez au pied des plantes, de préférence tôt le matin.',
                'mois' => [6, 7, 8],
            ],
            [
                'contenu' => 'Récoltez les graines bien mûres et conservez-les au sec.',
                'mois' => [8, 9, 10],
            ],
            [
                'contenu' => 'Ramassez les feuilles mortes pour enrichir le compost ou pailler les massifs.',
                'mois' => [10, 11],
            ],
            [
                'contenu' => 'Nettoyez et entretenez les outils de jardinage.',
                'mois' => [1, 12],
            ],
            [
                'contenu' => 'Observez régulièrement les plantes pour repérer les premiers signes de maladies.',
                'mois' => range(1, 12),
            ],
        ];

        foreach ($donneesConseils as $donnees) {
            $conseil = new Conseil();
            $conseil->setContenu($donnees['contenu']);

            foreach ($donnees['mois'] as $numero) {
                $conseil->addMoi($moisParNumero[$numero]);
            }

            $manager->persist($conseil);
        }

        // 4. Enregistrer tous les objets et leurs associations.
        $manager->flush();
    }
}
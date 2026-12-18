<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class UserController extends AbstractController
{
    #[Route('/user', name: 'app_user_create', methods: ['POST'])]
    public function create(
        Request $request,
        ValidatorInterface $validator,
        UserPasswordHasherInterface $passwordHasher,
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

        $user = new User();

        foreach (['login' => 'setLogin', 'ville' => 'setVille'] as $champ => $setter) {
            $valeur = $data->$champ ?? null;

            if (!is_string($valeur) || trim($valeur) === '') {
                return $this->json(
                    ['message' => "Le champ « $champ » est obligatoire et doit être un texte."],
                    400,
                );
            }

            $user->$setter(trim($valeur));
        }

        $password = $data->password ?? null;

        if (
            !is_string($password)
            || trim($password) === ''
            || strlen($password) > 72
            || str_contains($password, "\0")
        ) {
            return $this->json(
                ['message' => 'Le mot de passe est obligatoire, limité à 72 octets et ne doit pas contenir de caractère nul.'],
                400,
            );
        }

        $erreurs = [];
        foreach ($validator->validate($user) as $violation) {
            $erreurs[$violation->getPropertyPath()][] = $violation->getMessage();
        }

        if ($erreurs !== []) {
            return $this->json(['erreurs' => $erreurs], 400);
        }

        $user->setRoles(['ROLE_USER']);
        $user->setPassword($passwordHasher->hashPassword($user, $password));

        try {
            $entityManager->persist($user);
            $entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            return $this->json(['message' => 'Ce login est déjà utilisé.'], 400);
        }

        return $this->json([
            'id' => $user->getId(),
            'login' => $user->getLogin(),
            'ville' => $user->getVille(),
        ], 201);
    }
        #[Route('/user/{id}', name: 'app_user_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function update(
        int $id,
        Request $request,
        ValidatorInterface $validator,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $user = $entityManager->find(User::class, $id);

        if ($user === null) {
            return $this->json(['message' => 'Utilisateur introuvable.'], 404);
        }

        try {
            $data = json_decode($request->getContent(), flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->json(['message' => 'Le JSON est invalide.'], 400);
        }

        if (!$data instanceof \stdClass || (array) $data === []) {
            return $this->json(['message' => 'Envoie au moins un champ à modifier.'], 400);
        }

        if (array_diff(array_keys((array) $data), ['login', 'ville', 'password']) !== []) {
            return $this->json(['message' => 'Champs autorisés : login, ville et password.'], 400);
        }

        foreach (['login' => 'setLogin', 'ville' => 'setVille'] as $champ => $setter) {
            if (!property_exists($data, $champ)) {
                continue;
            }

            $valeur = $data->$champ;

            if (!is_string($valeur) || trim($valeur) === '') {
                return $this->json(['message' => "Le champ « $champ » doit être un texte non vide."], 400);
            }

            $user->$setter(trim($valeur));
        }

        $erreurs = [];
        foreach ($validator->validate($user) as $violation) {
            $erreurs[$violation->getPropertyPath()][] = $violation->getMessage();
        }

        if ($erreurs !== []) {
            return $this->json(['erreurs' => $erreurs], 400);
        }

        if (property_exists($data, 'password')) {
            $password = $data->password;

            if (!is_string($password) || trim($password) === ''
                || strlen($password) > 72 || str_contains($password, "\0")) {
                return $this->json(['message' => 'Le mot de passe est invalide.'], 400);
            }

            $user->setPassword($passwordHasher->hashPassword($user, $password));
        }

        try {
            $entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            return $this->json(['message' => 'Ce login est déjà utilisé.'], 400);
        }

        return $this->json([
            'id' => $user->getId(),
            'login' => $user->getLogin(),
            'ville' => $user->getVille(),
        ]);
    }

    #[Route('/user/{id}', name: 'app_user_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        $user = $entityManager->find(User::class, $id);

        if ($user === null) {
            return $this->json(['message' => 'Utilisateur introuvable.'], 404);
        }

        $entityManager->remove($user);
        $entityManager->flush();

        return $this->json(['message' => 'Utilisateur supprimé.']);
    }
}
<?php

namespace App\Controller\Profile;

use App\Form\UserProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/profile')]
class ProfileController extends AbstractController
{
    #[Route('', name: 'profile')]
    public function profile(): Response
    {
        $user = $this->getUser();

        return $this->render('profile/profile_index.html.twig', [
            'user' => $user,
        ]);
    }

 #[Route('/edit', name: 'profile_edit')]
public function edit(Request $request, EntityManagerInterface $em): Response
{
    $user = $this->getUser();

    if ($request->isMethod('POST')) {
        $user->setPhone($request->request->get('phone'));
        $user->setAddress($request->request->get('address'));
        $user->setZipCode($request->request->get('zipCode'));
        $user->setCity($request->request->get('city'));

        $em->persist($user);
        $em->flush();

        $this->addFlash('success', 'Vos informations ont été mises à jour.');

        return $this->redirectToRoute('profile');
    }

    return $this->render('profile/profile_edit.html.twig', [
        'user' => $user,
    ]);
}
}

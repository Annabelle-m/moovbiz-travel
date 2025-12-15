<?php

namespace App\Controller;

use App\Entity\TravelRequest;
use App\Form\TravelRequestType;
use App\Repository\TravelRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request as HttpRequest;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/travel-request')]
final class TravelRequestController extends AbstractController
{
    #[Route(name: 'app_travel_request_index', methods: ['GET'])]
    public function index(TravelRequestRepository $travelRequestRepository): Response
    {
        return $this->render('travel_request/index.html.twig', [
            'travel_requests' => $travelRequestRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_travel_request_new', methods: ['GET', 'POST'])]
    public function new(HttpRequest $request, EntityManagerInterface $entityManager): Response
    {
        $travelRequest = new TravelRequest();
        $form = $this->createForm(TravelRequestType::class, $travelRequest);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($travelRequest);
            $entityManager->flush();

            return $this->redirectToRoute('app_travel_request_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('travel_request/new.html.twig', [
            'travel_request' => $travelRequest,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_travel_request_show', methods: ['GET'])]
    public function show(TravelRequest $travelRequest): Response
    {
        return $this->render('travel_request/show.html.twig', [
            'travel_request' => $travelRequest,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_travel_request_edit', methods: ['GET', 'POST'])]
    public function edit(HttpRequest $request, TravelRequest $travelRequest, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(TravelRequestType::class, $travelRequest);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_travel_request_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('travel_request/edit.html.twig', [
            'travel_request' => $travelRequest,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_travel_request_delete', methods: ['POST'])]
    public function delete(HttpRequest $request, TravelRequest $travelRequest, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$travelRequest->getId(), $request->request->get('_token'))) {
            $entityManager->remove($travelRequest);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_travel_request_index', [], Response::HTTP_SEE_OTHER);
    }
}

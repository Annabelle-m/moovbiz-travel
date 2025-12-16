<?php

namespace App\Controller\Traveller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/traveller')]
class BudgetController extends AbstractController
{
    #[Route('/budget', name: 'traveller_budget')]
    public function index(): Response
    {
        return $this->render('dashboard/traveller/budget.html.twig');
    }
}

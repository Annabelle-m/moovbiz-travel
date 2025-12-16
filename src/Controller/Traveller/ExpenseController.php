<?php

namespace App\Controller\Traveller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/traveller')]
class ExpenseController extends AbstractController
{
    #[Route('/expenses', name: 'traveller_expenses')]
    public function index(): Response
    {
        return $this->render('dashboard/traveller/expenses.html.twig');
    }

    #[Route('/expense/new', name: 'traveller_expense_new')]
    public function new(): Response
    {
        return $this->render('dashboard/traveller/expense_new.html.twig');
    }
}

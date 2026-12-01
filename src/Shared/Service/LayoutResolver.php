<?php

namespace App\Shared\Service;

use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;
use App\Shared\Constant\Template;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Chooses the page shell (layout) and the "home" route for the current user's role.
 * Replaces the admin/consultant `if` that used to be copied in every controller.
 */
final class LayoutResolver
{
    public function __construct(private readonly AuthorizationCheckerInterface $authorizationChecker)
    {
    }

    public function layout(): string
    {
        return $this->isAdmin() ? Template::ADMIN_LAYOUT : Template::CONSULTANT_LAYOUT;
    }

    public function dashboardRoute(): string
    {
        return $this->isAdmin() ? Routes::ADMIN_DASHBOARD : Routes::CONSULTANT_DASHBOARD;
    }

    /**
     * Variables every page extending the shell needs.
     *
     * @return array{layout: string, dashboard_route: string}
     */
    public function viewContext(): array
    {
        return [
            'layout' => $this->layout(),
            'dashboard_route' => $this->dashboardRoute(),
        ];
    }

    private function isAdmin(): bool
    {
        return $this->authorizationChecker->isGranted(Role::ADMIN);
    }
}

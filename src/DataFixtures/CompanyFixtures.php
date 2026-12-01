<?php

namespace App\DataFixtures;

use App\Account\Entity\Company;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class CompanyFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $company = new Company();
        $company->setNameCompany('My Company');
        $company->setAddress('10 rue de la Paix');
        $company->setZipCode('75002');
        $company->setCity('Paris');
        $company->setEmail('contact@mycompany.mc.fr');
        $company->setPhone('0102030405');

        $manager->persist($company);
        $manager->flush();

        // Référence pour les autres fixtures
        $this->addReference('my_company', $company);
    }
}

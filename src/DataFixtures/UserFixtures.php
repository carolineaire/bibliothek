<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    public const COUNT = 20;

    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        // Création de l'administrateur
        $admin = new User();

        $admin->setFirstName('Admin');
        $admin->setLastName('Bibliothek');
        $admin->setEmail('admin@bibliothek.fr');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setCreatedAt(
            new \DateTimeImmutable('-2 years')
        );

        $admin->setPassword(
            $this->passwordHasher->hashPassword($admin, 'Admin123!')
        );

        $manager->persist($admin);
        $this->addReference('admin', $admin);

        // Création des utilisateurs classiques
        for ($i = 0; $i < self::COUNT; $i++) {
            $user = new User();

            $user->setFirstName($faker->firstName());
            $user->setLastName($faker->lastName());
            $user->setEmail(
                $i === 0
                    ? 'user@bibliothek.fr'
                    : $faker->unique()->safeEmail()
            );

            $user->setRoles(['ROLE_USER']);

            $user->setCreatedAt(
                \DateTimeImmutable::createFromMutable(
                    $faker->dateTimeBetween('-2 years', '-1 month')
                )
            );

            $user->setPassword(
                $this->passwordHasher->hashPassword($user, 'User123!')
            );

            $manager->persist($user);

            $this->addReference('user_' . $i, $user);
        }

        $manager->flush();
    }
}

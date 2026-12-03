<?php

namespace App\DataFixtures;

use App\Entity\Book;
use App\Entity\User;
use App\Entity\Loan;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class LoanFixtures extends Fixture implements DependentFixtureInterface
{
    public const COUNT = 100;

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        $now = new \DateTimeImmutable();

        $bookLoans = [];
        $count = 0;

        while ($count < self::COUNT) {
            // Sélection d'un livre
            $bookIndex = $faker->numberBetween(
                0,
                BookFixtures::COUNT - 1
            );

            $book = $this->getReference(
                'book_' . $bookIndex,
                Book::class
            );

            // Sélection d'un utilisateur
            $userIndex = $faker->numberBetween(
                0,
                UserFixtures::COUNT - 1
            );

            $user = $this->getReference(
                'user_' . $userIndex,
                User::class
            );

            // Date minimale possible pour l'emprunt
            $minimumDate = max(
                $book->getCreatedAt(),
                $user->getCreatedAt(),
                $now->modify('-6 months')
            );

            $borrowedAt = \DateTimeImmutable::createFromMutable(
                $faker->dateTimeBetween(
                    \DateTime::createFromImmutable($minimumDate),
                    \DateTime::createFromImmutable($now)
                )
            );

            $dueDate = $borrowedAt->modify('+21 days');

            $returnedAt = null;

            // Environ 70 % des emprunts sont retournés
            if ($faker->boolean(70)) {
                $returnLimit = min(
                    $borrowedAt->modify('+45 days'),
                    $now
                );

                if ($returnLimit <= $borrowedAt) {
                    continue;
                }

                $returnedAt = \DateTimeImmutable::createFromMutable(
                    $faker->dateTimeBetween(
                        \DateTime::createFromImmutable(
                            $borrowedAt->modify('+1 second')
                        ),
                        \DateTime::createFromImmutable($returnLimit)
                    )
                );
            }

            // Vérification des emprunts simultanés
            $end = $returnedAt ?? $now;

            $existingLoans = $bookLoans[$bookIndex] ?? [];
            $events = [];

            $events[] = [$borrowedAt->getTimestamp(), 1];
            $events[] = [$end->getTimestamp(), -1];

            $duplicate = false;

            foreach ($existingLoans as $existingLoan) {
                $existingStart = $existingLoan->getBorrowedAt();
                $existingEnd = $existingLoan->getReturnedAt() ?? $now;

                // Vérification du chevauchement des périodes
                if (
                    $borrowedAt < $existingEnd
                    && $end > $existingStart
                ) {
                    if ($existingLoan->getUser() === $user) {
                        $duplicate = true;
                        break;
                    }

                    $events[] = [
                        max($borrowedAt, $existingStart)->getTimestamp(),
                        1
                    ];

                    $events[] = [
                        min($end, $existingEnd)->getTimestamp(),
                        -1
                    ];
                }
            }

            if ($duplicate) {
                continue;
            }

            // Les retours sont traités avant les nouveaux emprunts
            sort($events);

            $simultaneousLoans = 0;
            $available = true;

            foreach ($events as [$timestamp, $variation]) {
                $simultaneousLoans += $variation;

                if ($simultaneousLoans > $book->getQuantity()) {
                    $available = false;
                    break;
                }
            }

            if (!$available) {
                continue;
            }

            // Création de l'emprunt
            $loan = new Loan();

            $loan->setBook($book);
            $loan->setUser($user);
            $loan->setBorrowedAt($borrowedAt);
            $loan->setDueDate($dueDate);
            $loan->setReturnedAt($returnedAt);

            $manager->persist($loan);

            $bookLoans[$bookIndex][] = $loan;

            $count++;
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            BookFixtures::class,
            UserFixtures::class,
        ];
    }
}

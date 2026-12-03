<?php

namespace App\DataFixtures;

use App\Entity\Author;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class AuthorFixtures extends Fixture
{
    public const COUNT = 30;

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        for ($i = 0; $i < self::COUNT; $i++) {
            $author = new Author();

            $author->setFirstName($faker->firstName());
            $author->setLastName($faker->lastName());
            $author->setBiography($faker->paragraph(5));
            $author->setBirthDate(
                $faker->dateTimeBetween('-90 years', '-30 years')
            );

            $manager->persist($author);

            $this->addReference('author_' . $i, $author);
        }

        $manager->flush();
    }
}

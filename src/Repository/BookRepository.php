<?php

namespace App\Repository;

use App\Entity\Book;
use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    public function findLatestByCategory(Category $category, int $limit = 5): array
    {
        return $this->createQueryBuilder('b')
            ->innerJoin('b.categories', 'c')
            ->where('c = :category')
            ->setParameter('category', $category)
            ->orderBy('b.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findByCategory(Category $category): array
    {
        return $this->createQueryBuilder('b')
            ->innerJoin('b.categories', 'c')
            ->where('c = :category')
            ->setParameter('category', $category)
            ->orderBy('b.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findLatestPaginated(int $page, int $limit = 20): Paginator
    {
        $query = $this->createQueryBuilder('b')
            ->orderBy('b.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery();

        return new Paginator($query);
    }

    // Tous les livres avec leurs auteurs et catégories (en une seule requête)
    public function findAllWithRelations(): array
    {
        return $this->createQueryBuilder('b')
            ->addSelect('a', 'c')
            ->leftJoin('b.authors', 'a')
            ->leftJoin('b.categories', 'c')
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

// Nombre total d'exemplaires (somme des quantités)
    public function countCopies(): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('SUM(b.quantity)')
            ->getQuery()
            ->getSingleScalarResult();
    }

// Nombre de livres par catégorie : [categoryId => total]
    public function countByCategory(): array
    {
        $rows = $this->createQueryBuilder('b')
            ->select('c.id AS categoryId, COUNT(b.id) AS total')
            ->join('b.categories', 'c')
            ->groupBy('c.id')
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'total', 'categoryId');
    }

//    /**
//     * @return Book[] Returns an array of Book objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('b.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Book
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}

<?php

namespace App\Repository;

use App\Entity\Loan;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Loan>
 */
class LoanRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Loan::class);
    }

    public function findByUserWithBook(User $user): array
    {
        return $this->createQueryBuilder('l')
            ->addSelect('b')
            ->join('l.book', 'b')
            ->andWhere('l.user = :user')
            ->setParameter('user', $user)
            ->orderBy('l.borrowedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    // Tous les emprunts, du plus récent au plus ancien
    public function findAllWithRelations(): array
    {
        return $this->createQueryBuilder('l')
            ->addSelect('b', 'u')
            ->join('l.book', 'b')
            ->join('l.user', 'u')
            ->orderBy('l.borrowedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

// Nombre d'exemplaires empruntés par livre : [bookId => total]
    public function countActiveByBook(): array
    {
        $rows = $this->createQueryBuilder('l')
            ->select('IDENTITY(l.book) AS bookId, COUNT(l.id) AS total')
            ->andWhere('l.returnedAt IS NULL')
            ->groupBy('l.book')
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'total', 'bookId');
    }

// Nombre d'emprunts en retard
    public function countLate(): int
    {
        return (int) $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->andWhere('l.returnedAt IS NULL')
            ->andWhere('l.dueDate < :today')
            ->setParameter('today', new \DateTimeImmutable('today'))
            ->getQuery()
            ->getSingleScalarResult();
    }

//    /**
//     * @return Loan[] Returns an array of Loan objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('l')
//            ->andWhere('l.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('l.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Loan
//    {
//        return $this->createQueryBuilder('l')
//            ->andWhere('l.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}

<?php

namespace App\Repository;

use App\Entity\Book;
use App\Search\Book\BookSearch;
use App\Search\Book\BookSortableColumn;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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

    public function getById(int $id): Book
    {
        return $this->find($id);
    }

    /**
     * @return list<Book>
     */
    public function listAll(): array
    {
        $qb = $this->createQueryBuilder('book');

        $qb
            ->leftJoin('book.genres', 'genres')
            ->addSelect('genres')
            ->leftJoin('book.authors', 'authors')
            ->addSelect('authors')
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return list<Book>
     */
    public function search(BookSearch $search): array
    {
        $qb = $this->createQueryBuilder('book');

        $qb = $qb
            ->leftJoin('book.genres', 'genre')
            ->addSelect('genre')
            ->innerJoin('book.authors', 'author')
            ->addSelect('author')
        ;

        if ($search->criteria->q !== null) {
            $qb = $qb
                ->andWhere($qb->expr()->like('book.title', ':q'))
                ->setParameter('q', "%{$search->criteria->q}%")
            ;
        }

        if ($search->criteria->author !== null) {
            $qb = $qb
                ->andWhere($qb->expr()->like('author.name', ':author'))
                ->setParameter('author', "%{$search->criteria->author}%")
            ;
        }

        if ($search->criteria->genre !== null) {
            $qb = $qb
                ->andWhere($qb->expr()->like('genre.name', ':genre'))
                ->setParameter('genre', "%{$search->criteria->genre}%")
            ;
        }

        if ($search->criteria->available !== null) {
            $qb = $qb
                ->andWhere($qb->expr()->eq('book.available', ':available'))
                ->setParameter('available', $search->criteria->available)
            ;
        }

        if ($search->sort->sort !== null) {
            $queryColumn = match($search->sort->sort) {
                BookSortableColumn::Title => 'book.title',
                BookSortableColumn::PublicationDate => 'book.publicationDate',
                BookSortableColumn::Author => 'author.name',
            };

            $qb = $qb
                ->orderBy($queryColumn, $search->sort->direction)
            ;
        }

        return $qb->getQuery()->getResult();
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

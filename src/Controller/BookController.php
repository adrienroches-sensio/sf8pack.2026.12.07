<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\BookRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

final class BookController extends AbstractController
{
    #[Route(
        path: '/books',
        name: 'app_book_index',
        methods: ['GET'],
    )]
    public function index(BookRepository $bookRepository): Response
    {
        $books = $bookRepository->listAll();

        return $this->render('book/index.html.twig', [
            'books' => $books,
        ]);
    }

    #[Route(
        path: '/books/{id}',
        name: 'app_book_show',
        requirements: [
            'id' => Requirement::DIGITS,
        ],
        methods: ['GET'],
        priority: -1,
    )]
    public function show(BookRepository $bookRepository, string $id): Response
    {
        $book = $bookRepository->getById($id);

        return $this->render('book/show.html.twig', [
            'book' => $book,
        ]);
    }

    #[Route(
        path: '/books/new',
        name: 'app_book_new',
        methods: ['GET'],
    )]
    public function new(): Response
    {
        return new Response('new');
    }
}

<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\BookRepository;
use App\Search\Book\BookSearch;
use App\Search\Book\BookSearchCriteria;
use App\Search\Book\BookSearchSortable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use function clamp;
use const PHP_INT_MAX;

final class BookController extends AbstractController
{
    #[Route(
        path: '/books',
        name: 'app_book_index',
        methods: ['GET'],
    )]
    public function index(
        Request $request,
        BookRepository $bookRepository,

        #[MapQueryString]
        BookSearchSortable $bookSearchSortable = new BookSearchSortable(),

        #[MapQueryParameter]
        int $page = 1,
    ): Response {
        $bookSearchCriteria = new BookSearchCriteria();

        $form = $this->createForm(BookSearchCriteria::class, $bookSearchCriteria);
        $form->handleRequest($request);

        $bookSearch = new BookSearch($bookSearchCriteria, $bookSearchSortable);

        $page = clamp($page, 1, PHP_INT_MAX);
        $books = $bookRepository->search($bookSearch, pageNumber: $page);

        return $this->render('book/index.html.twig', [
            'books' => $books,
            'search_form' => $form,
            'book_sortable' => $bookSearchSortable,
            'book_paginate_page' => $page,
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
    public function show(BookRepository $bookRepository, int $id): Response
    {
        $book = $bookRepository->getById($id);

        return $this->render('book/show.html.twig', [
            'book' => $book,
        ]);
    }
}

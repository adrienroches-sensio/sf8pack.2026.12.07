<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\BookSearchType;
use App\Repository\BookRepository;
use App\Search\Book\BookSearch;
use App\Search\Book\BookSearchCriteria;
use App\Search\Book\BookSearchSortable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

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

        #[MapQueryString] BookSearchSortable $bookSearchSortable = new BookSearchSortable(),
    ): Response {
        $bookSearchCriteria = new BookSearchCriteria();

        $form = $this->createForm(BookSearchType::class, $bookSearchCriteria);
        $form->handleRequest($request);

        $bookSearch = new BookSearch($bookSearchCriteria, $bookSearchSortable);
        $books = $bookRepository->search($bookSearch);

        return $this->render('book/index.html.twig', [
            'books' => $books,
            'search_form' => $form,
            'book_sortable' => $bookSearchSortable,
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

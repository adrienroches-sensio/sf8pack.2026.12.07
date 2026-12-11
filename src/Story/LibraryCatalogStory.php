<?php

namespace App\Story;

use App\Entity\Genre;
use App\Factory\AuthorFactory;
use App\Factory\BookFactory;
use App\Factory\GenreFactory;
use App\Factory\LoanFactory;
use App\Factory\UserFactory;
use DateTimeImmutable;
use Zenstruck\Foundry\Attribute\AsFixture;
use Zenstruck\Foundry\Story;
use function array_map;
use function array_values;
use function count;
use function dirname;
use function random_int;

#[AsFixture('catalog')]
final class LibraryCatalogStory extends Story
{
    public function build(): void
    {
        UserFactory::createReader();
        UserFactory::createWebmaster();
        UserFactory::createLibrarian();
        UserFactory::createManager();
        UserFactory::createAdmin();

        GenreFactory::createDefinedSet();

        /**
         * @var list<array{
         *     'title': non-empty-string,
         *     'isbn': numeric-string,
         *     'summary': non-empty-string,
         *     'publicationDate': DateTimeImmutable,
         *     'available': boolean,
         *     'language': non-empty-string,
         *     'coverUrl': non-empty-string,
         *     'author': non-empty-string,
         *     'genres': list<non-empty-string>,
         * }> $booksData
         */
        $booksData = array_values(require dirname(__DIR__, 2) . '/fixtures/book_fixtures.php');

        BookFactory::createMany(count($booksData), static function (int $i) use ($booksData): array {
            $bookIndex = $i - 1;
            $bookData = $booksData[$bookIndex];

            $genres = array_map(
                static fn (string $genreName): Genre => GenreFactory::findOrCreate(['name' => $genreName]),
                $bookData['genres']
            );

            $authors = [AuthorFactory::findOrCreate(['name' => $bookData['author']])];

            unset(
                $bookData['author'],
                $bookData['genres'],
            );

            $bookData['genres'] = $genres;
            $bookData['authors'] = $authors;
            $bookData['addedBy'] = $i % 3 === 0 ? UserFactory::find(['username' => 'reader']) : UserFactory::find(['username' => 'librarian']);

            return $bookData;
        });

        LoanFactory::new()
            ->many(floor(count($booksData) / 2))
            ->create(static function (): array {
                return [
                    'book' => BookFactory::find(['available' => false]),
                    'user' => UserFactory::random(),
                ];
            })
        ;

        UserFactory::createMany(10);
        GenreFactory::createMany(15);
        AuthorFactory::createMany(15);
        BookFactory::createMany(500, static function(): array {
            $data = [];

            $totalGenre = random_int(0, 3);

            if ($totalGenre !== 0) {
                $genres = [];
                for ($i = 0; $i < $totalGenre; $i++) {
                    $genres[] = GenreFactory::random();
                }

                $data['genres'] = $genres;
            }

            $totalAuthor = random_int(1, 2);

            if ($totalAuthor !== 0) {
                $authors = [];
                for ($i = 0; $i < $totalAuthor; $i++) {
                    $authors[] = AuthorFactory::random();
                }

                $data['authors'] = $authors;
            }

            $data['addedBy'] = UserFactory::random();

            return $data;
        });
    }
}

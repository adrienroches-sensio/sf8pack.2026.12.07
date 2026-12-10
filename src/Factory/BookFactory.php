<?php

namespace App\Factory;

use App\Entity\Book;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;
use function rtrim;

/**
 * @extends PersistentObjectFactory<Book>
 */
final class BookFactory extends PersistentObjectFactory
{
    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#factories-as-services
     *
     * @todo inject services if required
     */
    public function __construct()
    {
    }

    #[\Override]
    public static function class(): string
    {
        return Book::class;
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     *
     * @todo add your default values here
     */
    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'title' => rtrim(self::faker()->sentence(random_int(2, 5)), '.'),
            'isbn' => self::faker()->unique()->isbn13(),
            'summary' => self::faker()->sentences(6, true),
            'publicationDate' => self::faker()->optional()->passthrough(\DateTimeImmutable::createFromMutable(self::faker()->dateTimeThisDecade())),
            'available' => self::faker()->boolean(),
            'language' => self::faker()->languageCode(),
            'coverUrl' => self::faker()->imageUrl(),
            'addedBy' => null,
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[\Override]
    protected function initialize(): static
    {
        return $this
            // ->afterInstantiate(function(Book $book): void {})
        ;
    }
}

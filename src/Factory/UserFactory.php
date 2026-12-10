<?php

namespace App\Factory;

use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;
use function random_int;

/**
 * @extends PersistentObjectFactory<User>
 */
final class UserFactory extends PersistentObjectFactory
{
    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#factories-as-services
     *
     * @todo inject services if required
     */
    public function __construct(
        private UserPasswordHasherInterface $hasher
    ) {
    }

    #[\Override]
    public static function class(): string
    {
        return User::class;
    }

    public static function createReader(): User
    {
        return self::createOne([
            'username' => 'reader',
            'password' => 'reader',
            'roles' => [],
        ]);
    }

    public static function createWebmaster(): User
    {
        return self::createOne([
            'username' => 'webmaster',
            'password' => 'webmaster',
            'roles' => ['ROLE_WEBMASTER'],
        ]);
    }

    public static function createLibrarian(): User
    {
        return self::createOne([
            'username' => 'librarian',
            'password' => 'librarian',
            'roles' => ['ROLE_LIBRARIAN'],
        ]);
    }

    public static function createManager(): User
    {
        return self::createOne([
            'username' => 'manager',
            'password' => 'manager',
            'roles' => ['ROLE_MANAGER'],
        ]);
    }

    public static function createAdmin(): User
    {
        return self::createOne([
            'username' => 'admin',
            'password' => 'admin',
            'roles' => ['ROLE_ADMIN'],
        ]);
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
            'password' => self::faker()->password(10),
            'roles' => self::faker()->randomElements([
                'ROLE_USER',
                'ROLE_WEBMASTER',
                'ROLE_LIBRARIAN',
                'ROLE_MANAGER',
                'ROLE_ADMIN',
            ], count: random_int(0, 2)),
            'username' => self::faker()->userName(),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[\Override]
    protected function initialize(): static
    {
        return $this->afterInstantiate(fn (User $user): User =>
            $user->setPassword($this->hasher->hashPassword($user, $user->getPassword()))
        );
    }
}

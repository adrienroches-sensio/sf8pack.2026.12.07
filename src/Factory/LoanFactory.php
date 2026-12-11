<?php

namespace App\Factory;

use App\Entity\Loan;
use App\Loan\LoanManager;
use App\Loan\LoanStatus;
use DateInterval;
use DateTimeImmutable;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Loan>
 */
final class LoanFactory extends PersistentObjectFactory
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
        return Loan::class;
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     *
     * @todo add your default values here
     */
    #[\Override]
    protected function defaults(): array|callable
    {
        $loanDate = \DateTimeImmutable::createFromMutable(self::faker()->dateTimeThisDecade(max: '-1 day'));

        return [
            'book' => BookFactory::random(),
            'status' => self::faker()->randomElement(LoanStatus::cases()),
            'loanDate' => $loanDate,
            'dueDate' => $loanDate->add(new DateInterval(LoanManager::DEFAULT_DURATION)),
            'user' => UserFactory::random(),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[\Override]
    protected function initialize(): static
    {
        return $this
            ->afterInstantiate(function(Loan $loan): void {
                $today = new DateTimeImmutable('today');

                if ($loan->getStatus() === LoanStatus::Returned) {
                    $loan->setReturnDate(DateTimeImmutable::createFromMutable(self::faker()->dateTimeBetween(
                        $loan->getLoanDate()->format('c'),
                        $loan->getDueDate()->format('c'),
                    )));
                    $loan->getBook()->setAvailable(true);

                    return;
                }

                $loan->getBook()->setAvailable(false);
                $loan->setReturnDate(null);

                if ($loan->getStatus() === LoanStatus::Overdue) {
                    $dueMax = $today->modify('-1 day');
                    $due = self::faker()->dateTimeBetween(
                        $dueMax->modify('-30 days')->format('c'),
                        $dueMax->format('c'),
                    );
                } else {
                    $dueMin = $today->modify('+1 day');
                    $due = self::faker()->dateTimeBetween(
                        $dueMin->format('c'),
                        $dueMin->modify('+30 days')->format('c'),
                    );
                }
                $loan->setDueDate(DateTimeImmutable::createFromMutable($due));

                $loan->setLoanDate($loan->getDueDate()->sub(new DateInterval(LoanManager::DEFAULT_DURATION)));

                if ($loan->getLoanDate() < $today && $loan->getDueDate() > $today) {
                    $loan->setStatus(LoanStatus::Active);
                }
            })
        ;
    }
}

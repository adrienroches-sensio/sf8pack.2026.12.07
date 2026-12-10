<?php

declare(strict_types=1);

namespace App\Form;

use App\Repository\GenreRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class GenreNameChoiceType extends AbstractType
{
    public function __construct(
        private GenreRepository $genreRepository,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $loader = function (): array {
            $genres = $this->genreRepository->listAll();
            $genreChoices = [];
            foreach ($genres as $genre) {
                $genreChoices[$genre->getName()] = $genre->getName();
            }

            return $genreChoices;
        };

        $resolver->setDefaults([
            'choices' => $loader(),
        ]);
    }

    public function getParent(): string
    {
        return ChoiceType::class;
    }
}

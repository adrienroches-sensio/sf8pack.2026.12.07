<?php

declare(strict_types=1);

namespace App\Search\Book;

use App\Form\GenreNameChoiceType;
use Symfony\Component\Form\Attribute\AsFormType;
use Symfony\Component\Form\Attribute\FormField;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

#[AsFormType(options: [
    'method' => 'GET',
    'csrf_protection' => false,
    'allow_extra_fields' => true,
])]
final class BookSearchCriteria
{
    public function __construct(
        #[FormField(type: SearchType::class, options: [
            'label' => 'Title',
            'required' => false,
        ])]
        public string|null $q = null,

        #[FormField(type: TextType::class, options: [
            'label' => 'Author',
            'required' => false,
        ])]
        public string|null $author = null,

        #[FormField(type: GenreNameChoiceType::class, options: [
            'label' => 'Genre',
            'required' => false,
        ])]
        public string|null $genre = null,

        #[FormField(type: ChoiceType::class, options: [
            'label' => 'Only available books',
            'required' => false,
            'choices' => [
                'Yes' => true,
                'No' => false,
            ]
        ])]
        public bool|null $available = null,
    ) {
    }
}

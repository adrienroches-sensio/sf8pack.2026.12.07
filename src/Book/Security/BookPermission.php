<?php

declare(strict_types=1);

namespace App\Book\Security;

enum BookPermission
{
    public const string CREATE = 'book/new';
    public const string EDIT_DETAILS = 'book/edit';
    public const string CHANGE_AVAILABILITY = 'book/change-availability';
}

SFPack - 2026.12.07
===================

# Install

```shell
$ git clone https://github.com/adrienroches-sensio/sf8pack.2026.12.07.git
$ cd "./sf8pack.2026.12.07"
$ symfony composer install
$ symfony console doctrine:migration:migrate --no-interaction --allow-no-migration
$ symfony console foundry:load-fixtures catalog --no-interaction
$ symfony serve
```

# Users

See roles matrix [here](./roles.mmd).

| username  | password  | roles                                                                                      |
|-----------|-----------|--------------------------------------------------------------------------------------------|
| reader    | reader    | `ROLE_USER`                                                                                |
| webmaster | webmaster | `ROLE_WEBMASTER` (inherits: [`ROLE_USER`])                                                 |
| librarian | librarian | `ROLE_LIBRARIAN` (inherits: [`ROLE_USER`])                                                 |
| manager   | manager   | `ROLE_MANAGER` (inherits: [`ROLE_LIBRARIAN`, `ROLE_USER`])                                 |
| admin     | admin     | `ROLE_ADMIN` (inherits: [`ROLE_WEBMASTER`, `ROLE_MANAGER`, `ROLE_LIBRARIAN`, `ROLE_USER`]) |

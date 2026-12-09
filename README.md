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

| username | password | roles        |
|----------|----------|--------------|
| user     | user     | -            |
| admin    | admin    | `ROLE_ADMIN` |

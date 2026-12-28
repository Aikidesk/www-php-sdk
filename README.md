Aikidesk WWW PHP SDK
============================

PHP 7.4 and newer, with Guzzle 6.5 or 7.

___

## Installation

```
composer require aikidesk/www-php-sdk:^1.0
```

Guzzle is not installed with it; your program needs `guzzlehttp/guzzle` in version 6.5 or 7.

## Versions

`1.x` keeps working with PHP 7.4 and Guzzle 6.5, and keeps its classes, codes and messages. Changes of behaviour go into `2.0`.

`dev-master` is the state of the last merge. Please use `^1.0` instead.

## Errors

Each error is an exception with the HTTP status as its code. All of them extend `ApiException`.

| Method | What it gives |
|---|---|
| `getCode()` | The HTTP status, 500 when no answer came |
| `getReason()` | The reason for your log. It can hold technical details, so don't show it to people |
| `getBody()` | The whole answer as an array, `null` when it wasn't JSON |

`ConnectionException` means that no answer came, for example after a timeout. The request may have arrived all the same.

## License

[View the license](https://github.com/Aikidesk/www-php-sdk/blob/master/LICENSE) for this repo.
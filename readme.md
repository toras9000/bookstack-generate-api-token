# BookStack Customize - Generate API token

Generates an API token for the specified user.

For basic usage, generate the token by specifying the user's email address and the token name as shown below.

```
php artisan bookstack:generate-api-token --email user@example.com --name TestToken
```

The command options are as follows:

```
Description:
  Generate a new API token for a user

Usage:
  bookstack:generate-api-token [options]

Options:
      --email[=EMAIL]    The email address of the user to generate a token for
      --name[=NAME]      The name to give to the generated API token
      --expire[=EXPIRE]  Expiry date for the token in YYYY-MM-DD or YYYY/MM/DD format (optional)
      --format[=FORMAT]  Output format: text, json, or token (optional)
```

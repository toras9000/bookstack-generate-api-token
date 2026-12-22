<?php

use BookStack\Api\ApiToken;
use BookStack\Users\UserRepo;
use BookStack\Facades\Theme;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class GenerateApiTokenCommand extends Command
{
    protected $signature = 'bookstack:generate-api-token
                            {--email= : The email address of the user to generate a token}
                            {--name= : The name to give to the generated API token}
                            {--expire= : Expiry date for the token in YYYY-MM-DD or YYYY/MM/DD format (optional)}
                            {--format= : Output format: text, json, or token (optional)}';
    protected $description = 'Generate a new API token for a user';

    public function handle(UserRepo $userRepo): int
    {
        $validator = Validator::make(
            [
                'email'  => $this->option('email'),
                'name'   => $this->option('name'),
                'expire' => $this->option('expire'),
            ],
            [
                'email'   => ['required', 'email', 'min:5'],
                'name'    => ['required', 'max:250'],
                'expire'  => ['nullable', 'date_format:Y-m-d,Y/m/d'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return 1;
        }

        $userEmail = $validator->safe()->string('email')->toString();
        $tokenName = $validator->safe()->string('name')->toString();
        $expireDate = $validator->safe()->date('expire');

        $user = $userRepo->getByEmail($userEmail);
        if ($user === null) {
            $this->error('user not found.');
            return 2;
        }

        $tokenSecret = Str::random(32);

        $token = (new ApiToken())->forceFill([
            'name'       => $tokenName,
            'token_id'   => Str::random(32),
            'secret'     => Hash::make($tokenSecret),
            'user_id'    => $user->id,
            'expires_at' => $expireDate ?: ApiToken::defaultExpiry(),
        ]);

        $count = 0;
        while (ApiToken::query()->where('token_id', '=', $token->token_id)->exists()) {
            $count++;
            if (100 < $count) {
                $this->error('illegal state.');
                return 3;
            }
            $token->token_id = Str::random(32);
        }

        $token->save();

        $outputFormat = $this->option('format');

        if ($outputFormat === 'json') {
            $tokenInfo = [
                'token_id'     => $token->token_id,
                'token_secret' => $tokenSecret,
                'expires_at'   => $token->expires_at->toIso8601String(),
            ];
            $this->line((string) json_encode($tokenInfo, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        } else if ($outputFormat === 'token') {
            $this->line("{$token->token_id}:{$tokenSecret}");
        } else {
            $this->info("Token successfully created.");
            $this->info(".. Token ID: " . $token->token_id);
            $this->info(".. Token Secret: " . $tokenSecret);
        }
        return 0;
    }
}

Theme::registerCommand(new GenerateApiTokenCommand);

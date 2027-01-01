<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Redot\Auth\Panel;
use Redot\Http\Middleware\LowercaseEmail;
use Redot\Traits\LowercasesEmail;

class LowercaseEmailUser extends User
{
    use LowercasesEmail;

    public $timestamps = false;

    protected $table = 'lowercase_email_users';

    protected $guarded = [];
}

beforeEach(function () {
    Schema::create('lowercase_email_users', function (Blueprint $table) {
        $table->id();
        $table->string('username')->nullable();
        $table->string('email')->nullable();
    });
});

function submittedEmail(string $method, mixed $email): mixed
{
    $request = Request::create('/', $method, ['email' => $email]);

    (new LowercaseEmail)->handle($request, fn () => new Response);

    return $request->input('email');
}

it('lowercases a submitted email', function () {
    expect(submittedEmail('POST', 'Sara@Example.com'))->toBe('sara@example.com')
        ->and(submittedEmail('PUT', 'Sara@Example.com'))->toBe('sara@example.com');
});

it('leaves other values of the email input as typed', function () {
    expect(submittedEmail('GET', 'Sara@Example.com'))->toBe('Sara@Example.com')
        ->and(submittedEmail('POST', 'SaraAli'))->toBe('SaraAli')
        ->and(submittedEmail('POST', ['Sara@Example.com']))->toBe(['Sara@Example.com']);
});

it('saves an email in lowercase', function () {
    expect(LowercaseEmailUser::create(['email' => 'Sara@Example.com'])->fresh()->email)->toBe('sara@example.com')
        ->and(LowercaseEmailUser::create(['email' => null])->fresh()->email)->toBeNull();
});

it('tells another address from another case of the same one', function () {
    $user = LowercaseEmailUser::create([]);
    LowercaseEmailUser::query()->toBase()->update(['email' => 'Sara@Example.com']);
    $user = $user->fresh();

    expect($user->fill(['email' => 'SARA@example.com'])->emailWasChanged())->toBeFalse()
        ->and($user->fill(['email' => 'ali@example.com'])->emailWasChanged())->toBeTrue();
});

it('finds a user by email in any case, and by other identifiers as typed', function () {
    config(['auth.guards.members' => ['driver' => 'session', 'provider' => 'members']]);
    config(['auth.providers.members' => ['driver' => 'eloquent', 'model' => LowercaseEmailUser::class]]);

    $user = LowercaseEmailUser::create(['username' => 'SaraAli', 'email' => 'sara@example.com']);
    $panel = (new Panel('members'))->guard('members')->identifiers(['email', 'username']);

    expect($panel->findUser('SARA@Example.com')?->is($user))->toBeTrue()
        ->and($panel->findUser('SaraAli')?->is($user))->toBeTrue();
});

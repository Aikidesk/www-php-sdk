<?php
namespace Tests;

use GuzzleHttp\Psr7\Response;

class AddressesTest extends SdkTestCase
{
    /**
     * @dataProvider calls
     */
    public function testAsksForTheRightAddress(callable $call, $request, array $input = [])
    {
        $call($this->api(new Response(200, [], '{}')));

        self::assertSame($request, $this->lastRequest());
        self::assertSame($input, $this->lastInput() ?? []);
    }

    public static function calls()
    {
        return [
            'user' => [function ($api) { $api->users(5)->get(); }, 'GET /api/1.0/user/5'],
            'search' => [
                function ($api) { $api->users()->searchByEmail('a@example.com'); },
                'GET /api/1.0/user/email',
                ['email' => 'a@example.com'],
            ],
            'create a helpdesk' => [
                function ($api) { $api->instances()->create('Name', 'lv-1', 'Europe/London', 'uk', ['user_id' => 7]); },
                'POST /api/1.0/instance',
                ['name' => 'Name', 'subdomain' => 'lv-1', 'timezone' => 'Europe/London', 'locale' => 'uk', 'user_id' => 7],
            ],
            'archive' => [function ($api) { $api->instances(5)->archive(); }, 'PUT /api/1.0/instance/5/archive'],
            'recover' => [function ($api) { $api->instances(5)->recover(); }, 'PUT /api/1.0/instance/5/recover'],
            'delete' => [function ($api) { $api->instances(5)->delete(); }, 'DELETE /api/1.0/instance/5'],
            'API client' => [
                function ($api) { $api->instances(5)->oauth()->create('LV'); },
                'POST /api/1.0/instance/5/oauth',
                ['name' => 'LV'],
            ],
            'billing event' => [
                function ($api) { $api->instances(5)->billingEvent()->create(['package' => 'free']); },
                'POST /api/1.0/instance/5/billing/event',
                ['data' => '{"package":"free"}'],
            ],
            'setting' => [function ($api) { $api->instances(5)->setting(3)->delete(); }, 'DELETE /api/1.0/instance/5/setting/3'],
        ];
    }

    public function testAsksForAToken()
    {
        $tokens = $this->apiTokens(new Response(200, [], '{"access_token":"new","expires":1}'));
        $tokens->setOauthClientId('id');
        $tokens->setOauthClientSecret('not-a-secret');

        self::assertSame('new', $tokens->createClientCredentialsToken(['one', 'two'])->getData()['access_token']);
        self::assertSame('one,two', $this->lastInput()['scope']);
    }
}

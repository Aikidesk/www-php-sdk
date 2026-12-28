<?php
namespace Tests;

use Aikidesk\SDK\WWW\Api;
use Aikidesk\SDK\WWW\ApiTokens;
use Aikidesk\SDK\WWW\HttpClients\GuzzleV6;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use PHPUnit\Framework\TestCase;

abstract class SdkTestCase extends TestCase
{
    /**
     * @var array The requests that were sent
     */
    protected $sent = [];

    /**
     * @param \Psr\Http\Message\ResponseInterface|\Throwable ...$answers
     *
     * @return \Aikidesk\SDK\WWW\Api
     */
    protected function api(...$answers)
    {
        return new Api($this->client($answers));
    }

    /**
     * @param \Psr\Http\Message\ResponseInterface|\Throwable ...$answers
     *
     * @return \Aikidesk\SDK\WWW\ApiTokens
     */
    protected function apiTokens(...$answers)
    {
        return new ApiTokens($this->client($answers));
    }

    /**
     * @return string Method and address of the last request
     */
    protected function lastRequest()
    {
        $request = end($this->sent)['request'];

        return $request->getMethod() . ' ' . $request->getUri()->getPath();
    }

    /**
     * @return array
     */
    protected function lastInput()
    {
        return json_decode((string) end($this->sent)['request']->getBody(), true);
    }

    private function client(array $answers)
    {
        $this->sent = [];
        $stack = HandlerStack::create(new MockHandler($answers));
        $stack->push(Middleware::history($this->sent));

        return new GuzzleV6('', new Client(['handler' => $stack, 'base_uri' => 'https://desk.example/api/1.0/']));
    }
}

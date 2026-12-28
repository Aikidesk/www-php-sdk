<?php
namespace Tests;

use Aikidesk\SDK\WWW\Exceptions\ApiException;
use Aikidesk\SDK\WWW\Exceptions\BadGatewayException;
use Aikidesk\SDK\WWW\Exceptions\BadRequestException;
use Aikidesk\SDK\WWW\Exceptions\ConnectionException;
use Aikidesk\SDK\WWW\Exceptions\ForbiddenException;
use Aikidesk\SDK\WWW\Exceptions\InternalServerErrorException;
use Aikidesk\SDK\WWW\Exceptions\NotFoundException;
use Aikidesk\SDK\WWW\Exceptions\ServerUnavailableException;
use Aikidesk\SDK\WWW\Exceptions\ServerValidationException;
use Aikidesk\SDK\WWW\Exceptions\UnauthorizedException;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

class AnswersTest extends SdkTestCase
{
    public function testReadsTheData()
    {
        $answer = $this->get(new Response(200, [], '{"id":5}'));

        self::assertSame(['id' => 5], $answer->getData());
        self::assertSame(5, $answer['id']);
        self::assertSame(200, $answer->getResponseCode());
        self::assertSame('GET /api/1.0/instance/5', $this->lastRequest());
    }

    public function testAnEmptyAnswerIsNoError()
    {
        $answer = $this->get(new Response(204));

        self::assertNull($answer->getData());
        self::assertTrue($answer->isOk());
    }

    /**
     * Programs that use 1.x rely on this. A page in place of data becomes an error in 2.0.
     */
    public function testAPageInPlaceOfDataHasNoData()
    {
        self::assertNull($this->get(new Response(200, [], '<html>Missing helpdesk</html>'))->getData());
    }

    public function testSendsTheToken()
    {
        $api = $this->api(new Response(200, [], '{}'));
        $api->setAccessToken('a-token');
        $api->instances(5)->get();

        self::assertSame('Bearer a-token', $this->sent[0]['request']->getHeaderLine('Authorization'));
    }

    /**
     * @dataProvider errors
     */
    public function testAnErrorKeepsItsClassAndCode($code, $class)
    {
        $e = $this->failure(new Response($code, [], '{"error":"Short","error_message":"The long reason"}'));

        self::assertSame($class, get_class($e));
        self::assertSame($code, $e->getCode());
        self::assertSame('', $e->getMessage());
        self::assertSame('The long reason', $e->getReason());
        self::assertSame('Short', $e->getBody()['error']);
    }

    public static function errors()
    {
        return [
            [400, BadRequestException::class],
            [401, UnauthorizedException::class],
            [403, ForbiddenException::class],
            [404, NotFoundException::class],
            [422, ServerValidationException::class],
            [429, ApiException::class],
            [500, InternalServerErrorException::class],
            [502, BadGatewayException::class],
            [503, ServerUnavailableException::class],
        ];
    }

    /**
     * @dataProvider reasons
     */
    public function testFindsTheReason($body, $reason)
    {
        self::assertSame($reason, $this->failure(new Response(422, [], $body))->getReason());
    }

    public static function reasons()
    {
        return [
            'only the short one' => ['{"error":"unauthorized"}', 'unauthorized'],
            'validation' => ['{"errors":{"email":["The address is taken.","Second"]},"meta":null}', 'The address is taken.'],
            'nested' => ['{"error":{"error":"Not Found","error_message":"No such page"}}', 'No such page'],
        ];
    }

    public function testThePageOfTheMaintenanceHasAReasonToo()
    {
        $e = $this->failure(new Response(503, ['Retry-After' => '60'], '<html>Maintenance</html>'));

        self::assertInstanceOf(ServerUnavailableException::class, $e);
        self::assertNull($e->getBody());
        self::assertStringContainsString('503', $e->getReason());
    }

    public function testATimeoutIsTheSameWithEveryGuzzle()
    {
        $text = 'cURL error 28: Operation timed out';
        $e = $this->failure(new ConnectException($text, new Request('GET', 'x')));

        self::assertInstanceOf(ConnectionException::class, $e);
        self::assertInstanceOf(InternalServerErrorException::class, $e);
        self::assertSame(500, $e->getCode());
        self::assertSame($text, $e->getReason());
        // As it was: a program on Guzzle 6 shows the message to people.
        self::assertSame(defined(ClientInterface::class . '::VERSION') ? '' : $text, $e->getMessage());
        self::assertInstanceOf(ConnectException::class, $e->getMeta()['prevException']);
    }

    private function get($answer)
    {
        $api = $this->api($answer);

        return $api->instances(5)->get();
    }

    private function failure($answer)
    {
        try {
            $this->get($answer);
        } catch (ApiException $e) {
            return $e;
        }

        self::fail('No exception.');
    }
}

<?php
namespace Aikidesk\SDK\WWW\Exceptions;

use Exception;

class ApiException extends Exception
{

    /**
     * @var string
     */
    protected $url;

    /**
     * @var array
     */
    protected $meta;

    /**
     * ApiException constructor.
     * @param string $msg
     * @param int $code
     * @param string $url
     * @param array $meta
     */
    public function __construct($msg, $code, $url = '', $meta = [])
    {
        $this->url = $url;
        $this->meta = $meta;

        $prevException = null;
        if (isset($meta['prevException']) and $meta['prevException'] instanceof \Exception) {
            $prevException = $meta['prevException'];
        }

        parent::__construct($msg, (int)$code, $prevException);
    }

    /**
     * @return string
     */
    public function getUrl()
    {
        return $this->url;
    }

    /**
     * @return array|null
     */
    public function getBody()
    {
        $meta = $this->getMeta();
        if (!isset($meta['body'])) {
            return null;
        }

        return json_decode($meta['body'], true);
    }

    /**
     * What went wrong, for a log: it can hold technical details. getMessage() is empty for an answer of the API.
     *
     * @return string
     */
    public function getReason()
    {
        $body = $this->getBody();
        if (isset($body['error']) && is_array($body['error'])) {
            $body = $body['error'];
        }

        $reasons = [];
        if (is_array($body)) {
            $reasons = [$body['error_message'] ?? null, $body['error'] ?? null];
            $errors = $body['errors'] ?? null;
            if (is_array($errors)) {
                array_walk_recursive($errors, function ($text) use (&$reasons) {
                    $reasons[] = $text;
                });
            }
        }
        foreach ($reasons as $reason) {
            if (is_string($reason) && $reason !== '') {
                return $reason;
            }
        }

        return $this->getPrevious() === null ? $this->getMessage() : $this->getPrevious()->getMessage();
    }

    /**
     * @return array
     */
    public function getMeta()
    {
        return $this->meta;
    }
}

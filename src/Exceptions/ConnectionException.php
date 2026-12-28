<?php
namespace Aikidesk\SDK\WWW\Exceptions;

/**
 * No answer came: a timeout, or no connection. The request may have arrived all the same.
 */
class ConnectionException extends InternalServerErrorException
{
}

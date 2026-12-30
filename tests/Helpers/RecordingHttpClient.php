<?php

declare(strict_types=1);

namespace Searchcraft\Tests\Helpers;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Searchcraft\Api\Base;

/**
 * PSR-18 client that records every request it is given and answers with a
 * canned response.
 *
 * Used with real PSR-17 factories so that tests can assert on the request
 * exactly as it would go over the wire: method, URL, headers and body.
 */
class RecordingHttpClient implements ClientInterface
{
    /**
     * Endpoint the API classes built by {@see self::api} send to.
     */
    public const ENDPOINT = 'http://engine.test';

    /**
     * @var RequestInterface[]
     */
    public $requests = [];

    /**
     * @var int
     */
    private $status;

    /**
     * @var array<string, string>
     */
    private $headers;

    /**
     * @var string
     */
    private $body;

    /**
     * @param int $status HTTP status of the canned response.
     * @param string $body Body of the canned response.
     * @param array<string, string> $headers Headers of the canned response.
     */
    public function __construct(int $status = 200, string $body = '{}', array $headers = [])
    {
        $this->status = $status;
        $this->body = $body;
        $this->headers = $headers;
    }

    /**
     * Build an API class that sends through this recorder.
     *
     * @template T of Base
     * @param class-string<T> $apiClass The API class, e.g. `Search::class`.
     * @param string $apiKey The key the API class sends.
     * @return T
     */
    public function api(string $apiClass, string $apiKey = 'read-key'): Base
    {
        $factory = new HttpFactory();

        return new $apiClass($apiKey, self::ENDPOINT, $this, $factory, $factory);
    }

    /**
     * Record the request and return the canned response.
     *
     * @param RequestInterface $request The request the client would send.
     * @return ResponseInterface
     */
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;

        return new Response($this->status, $this->headers, $this->body);
    }

    /**
     * The most recently recorded request.
     *
     * @return RequestInterface
     */
    public function lastRequest(): RequestInterface
    {
        if ($this->requests === []) {
            throw new \LogicException('No request was sent');
        }

        return $this->requests[count($this->requests) - 1];
    }
}

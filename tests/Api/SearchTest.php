<?php

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Searchcraft\Api\Search;
use Searchcraft\Exception\SearchcraftException;
use Searchcraft\Tests\Helpers\RecordingHttpClient;

beforeEach(function () {
    $this->apiKey = 'test-api-key';
    $this->apiEndpoint = 'http://test-api-endpoint.com';
    $this->httpClient = Mockery::mock(ClientInterface::class);
    $this->requestFactory = Mockery::mock(RequestFactoryInterface::class);
    $this->streamFactory = Mockery::mock(StreamFactoryInterface::class);
    $this->request = Mockery::mock(RequestInterface::class);
    $this->response = Mockery::mock(ResponseInterface::class);
    $this->stream = Mockery::mock(StreamInterface::class);

    $this->search = new Search(
        $this->apiKey,
        $this->apiEndpoint,
        $this->httpClient,
        $this->requestFactory,
        $this->streamFactory
    );
});

afterEach(function () {
    Mockery::close();
});

test('Search::query with string query in fuzzy mode', function () {
    $indexName = 'test-index';
    $query = 'test query';
    $options = ['limit' => 10, 'mode' => 'fuzzy'];

    $expectedParams = [
        'query' => [
            'fuzzy' => [
                'ctx' => $query
            ]
        ],
        'limit' => 10
    ];

    $responseData = ['data' => ['hits' => []]];
    $responseJson = json_encode($responseData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('POST', $this->apiEndpoint . "/index/{$indexName}/search")
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
        ->andReturn($this->request);

    $this->streamFactory->shouldReceive('createStream')
        ->once()
        ->andReturn($this->stream);

    $this->request->shouldReceive('withBody')
        ->once()
        ->with($this->stream)
        ->andReturn($this->request);

    $this->httpClient->shouldReceive('sendRequest')
        ->once()
        ->with($this->request)
        ->andReturn($this->response);

    $this->response->shouldReceive('getBody')
        ->once()
        ->andReturn($this->stream);

    $this->response->shouldReceive('getStatusCode')
        ->once()
        ->andReturn(200);

    $this->stream->shouldReceive('__toString')
        ->once()
        ->andReturn($responseJson);

    $result = $this->search->query($indexName, $query, $options);

    expect($result)->toBe($responseData);
});

test('Search::query with string query in exact mode', function () {
    $indexName = 'test-index';
    $query = 'test query';
    $options = ['limit' => 10, 'mode' => 'exact'];

    $responseData = ['data' => ['hits' => []]];
    $responseJson = json_encode($responseData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('POST', $this->apiEndpoint . "/index/{$indexName}/search")
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
        ->andReturn($this->request);

    $this->streamFactory->shouldReceive('createStream')
        ->once()
        ->andReturn($this->stream);

    $this->request->shouldReceive('withBody')
        ->once()
        ->andReturn($this->request);

    $this->httpClient->shouldReceive('sendRequest')
        ->once()
        ->with($this->request)
        ->andReturn($this->response);

    $this->response->shouldReceive('getBody')
        ->once()
        ->andReturn($this->stream);

    $this->response->shouldReceive('getStatusCode')
        ->once()
        ->andReturn(200);

    $this->stream->shouldReceive('__toString')
        ->once()
        ->andReturn($responseJson);

    $result = $this->search->query($indexName, $query, $options);

    expect($result)->toBe($responseData);
});

test('Search::query with complex query', function () {
    $indexName = 'test-index';
    $query = [
        'bool' => [
            'must' => [
                ['term' => ['field' => 'value']]
            ]
        ]
    ];
    $options = ['limit' => 20, 'offset' => 10];

    $responseData = ['data' => ['hits' => []]];
    $responseJson = json_encode($responseData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('POST', $this->apiEndpoint . "/index/{$indexName}/search")
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
        ->andReturn($this->request);

    $this->streamFactory->shouldReceive('createStream')
        ->once()
        ->andReturn($this->stream);

    $this->request->shouldReceive('withBody')
        ->once()
        ->andReturn($this->request);

    $this->httpClient->shouldReceive('sendRequest')
        ->once()
        ->with($this->request)
        ->andReturn($this->response);

    $this->response->shouldReceive('getBody')
        ->once()
        ->andReturn($this->stream);

    $this->response->shouldReceive('getStatusCode')
        ->once()
        ->andReturn(200);

    $this->stream->shouldReceive('__toString')
        ->once()
        ->andReturn($responseJson);

    $result = $this->search->query($indexName, $query, $options);

    expect($result)->toBe($responseData);
});

test('Search::federatedQuery with string query', function () {
    $federationName = 'test-federation';
    $query = 'test query';
    $options = ['limit' => 10];

    $responseData = ['data' => ['hits' => []]];
    $responseJson = json_encode($responseData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('POST', $this->apiEndpoint . "/federation/{$federationName}/search")
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
        ->andReturn($this->request);

    $this->streamFactory->shouldReceive('createStream')
        ->once()
        ->andReturn($this->stream);

    $this->request->shouldReceive('withBody')
        ->once()
        ->andReturn($this->request);

    $this->httpClient->shouldReceive('sendRequest')
        ->once()
        ->with($this->request)
        ->andReturn($this->response);

    $this->response->shouldReceive('getBody')
        ->once()
        ->andReturn($this->stream);

    $this->response->shouldReceive('getStatusCode')
        ->once()
        ->andReturn(200);

    $this->stream->shouldReceive('__toString')
        ->once()
        ->andReturn($responseJson);

    $result = $this->search->federatedQuery($federationName, $query, $options);

    expect($result)->toBe($responseData);
});

test('Search::federatedQuery with complex query', function () {
    $federationName = 'test-federation';
    $query = [
        'bool' => [
            'must' => [
                ['term' => ['field' => 'value']]
            ]
        ]
    ];
    $options = ['limit' => 20, 'offset' => 10, 'order_by' => 'score', 'sort' => 'desc'];

    $responseData = ['data' => ['hits' => []]];
    $responseJson = json_encode($responseData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('POST', $this->apiEndpoint . "/federation/{$federationName}/search")
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
        ->andReturn($this->request);

    $this->streamFactory->shouldReceive('createStream')
        ->once()
        ->andReturn($this->stream);

    $this->request->shouldReceive('withBody')
        ->once()
        ->andReturn($this->request);

    $this->httpClient->shouldReceive('sendRequest')
        ->once()
        ->with($this->request)
        ->andReturn($this->response);

    $this->response->shouldReceive('getBody')
        ->once()
        ->andReturn($this->stream);

    $this->response->shouldReceive('getStatusCode')
        ->once()
        ->andReturn(200);

    $this->stream->shouldReceive('__toString')
        ->once()
        ->andReturn($responseJson);

    $result = $this->search->federatedQuery($federationName, $query, $options);

    expect($result)->toBe($responseData);
});

test('Search::searchSummary parses SSE events and invokes callback', function () {
    $indexName = 'products';
    $query = 'smartphone';
    $options = ['limit' => 5, 'mode' => 'fuzzy'];

    $sseBody = implode('', [
        "event: metadata\ndata: {\"results_count\":2,\"cached\":false}\n\n",
        "event: delta\ndata: {\"content\":\"Hello \"}\n\n",
        "event: delta\ndata: {\"content\":\"world\"}\n\n",
        "event: done\ndata: {\"results_count\":2}\n\n",
    ]);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('POST', $this->apiEndpoint . "/index/{$indexName}/search/summary")
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
        ->andReturn($this->request);

    $this->streamFactory->shouldReceive('createStream')
        ->once()
        ->andReturn($this->stream);

    $this->request->shouldReceive('withBody')
        ->once()
        ->andReturn($this->request);

    $this->httpClient->shouldReceive('sendRequest')
        ->once()
        ->with($this->request)
        ->andReturn($this->response);

    $this->response->shouldReceive('getStatusCode')
        ->once()
        ->andReturn(200);

    $this->response->shouldReceive('getBody')
        ->once()
        ->andReturn($this->stream);

    $this->stream->shouldReceive('rewind')->andReturnNull();
    $this->stream->shouldReceive('eof')
        ->andReturnValues([false, true]);
    $this->stream->shouldReceive('read')
        ->once()
        ->with(8192)
        ->andReturn($sseBody);

    $captured = [];
    $result = $this->search->searchSummary(
        $indexName,
        $query,
        $options,
        function (string $event, $data) use (&$captured) {
            $captured[] = [$event, $data];
        }
    );

    expect($result)->toBe([
        ['event' => 'metadata', 'data' => ['results_count' => 2, 'cached' => false]],
        ['event' => 'delta', 'data' => ['content' => 'Hello ']],
        ['event' => 'delta', 'data' => ['content' => 'world']],
        ['event' => 'done', 'data' => ['results_count' => 2]],
    ]);
    expect($captured)->toHaveCount(4);
    expect($captured[0])->toBe(['metadata', ['results_count' => 2, 'cached' => false]]);
    expect($captured[2])->toBe(['delta', ['content' => 'world']]);
});

test('Search::searchSummary throws on API error response', function () {
    $indexName = 'products';
    $query = 'smartphone';

    $errorJson = json_encode([
        'error' => [
            'message' => 'AI features are disabled for this index',
            'code' => 400,
        ],
    ]);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('POST', $this->apiEndpoint . "/index/{$indexName}/search/summary")
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
        ->andReturn($this->request);

    $this->streamFactory->shouldReceive('createStream')
        ->once()
        ->andReturn($this->stream);

    $this->request->shouldReceive('withBody')
        ->once()
        ->andReturn($this->request);

    $this->httpClient->shouldReceive('sendRequest')
        ->once()
        ->with($this->request)
        ->andReturn($this->response);

    $this->response->shouldReceive('getStatusCode')
        ->once()
        ->andReturn(400);

    $this->response->shouldReceive('getBody')
        ->once()
        ->andReturn($this->stream);

    $this->stream->shouldReceive('__toString')
        ->once()
        ->andReturn($errorJson);

    expect(fn() => $this->search->searchSummary($indexName, $query))
        ->toThrow(SearchcraftException::class, 'AI features are disabled for this index');
});

test('Search::query handles API error', function () {
    $indexName = 'test-index';
    $query = 'test query';

    $errorData = [
        'error' => [
            'message' => 'Index not found',
            'code' => 404
        ]
    ];
    $errorJson = json_encode($errorData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
        ->andReturn($this->request);

    $this->streamFactory->shouldReceive('createStream')
        ->andReturn($this->stream);

    $this->request->shouldReceive('withBody')
        ->andReturn($this->request);

    $this->httpClient->shouldReceive('sendRequest')
        ->once()
        ->andReturn($this->response);

    $this->response->shouldReceive('getBody')
        ->once()
        ->andReturn($this->stream);

    $this->response->shouldReceive('getStatusCode')
        ->once()
        ->andReturn(404);

    $this->stream->shouldReceive('__toString')
        ->once()
        ->andReturn($errorJson);

    expect(fn() => $this->search->query($indexName, $query))
        ->toThrow(SearchcraftException::class, 'Index not found');
});

test('Search::query with string query in dynamic mode', function () {
    $indexName = 'test-index';
    $query = 'test query';

    $expectedParams = [
        'query' => [
            'dynamic' => [
                'ctx' => $query
            ]
        ]
    ];

    $responseData = ['data' => ['hits' => []]];

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('POST', $this->apiEndpoint . "/index/{$indexName}/search")
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
        ->andReturn($this->request);

    $this->streamFactory->shouldReceive('createStream')
        ->once()
        ->with(json_encode($expectedParams, JSON_PRESERVE_ZERO_FRACTION))
        ->andReturn($this->stream);

    $this->request->shouldReceive('withBody')
        ->once()
        ->andReturn($this->request);

    $this->httpClient->shouldReceive('sendRequest')
        ->once()
        ->andReturn($this->response);

    $this->response->shouldReceive('getBody')
        ->once()
        ->andReturn($this->stream);

    $this->response->shouldReceive('getStatusCode')
        ->once()
        ->andReturn(200);

    $this->stream->shouldReceive('__toString')
        ->once()
        ->andReturn(json_encode($responseData));

    $result = $this->search->query($indexName, $query, ['mode' => 'dynamic']);

    expect($result)->toBe($responseData);
});

test('Search::query falls back to fuzzy for an unrecognised mode', function () {
    $indexName = 'test-index';
    $query = 'test query';

    $expectedParams = [
        'query' => [
            'fuzzy' => [
                'ctx' => $query
            ]
        ]
    ];

    $responseData = ['data' => ['hits' => []]];

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
        ->andReturn($this->request);

    $this->streamFactory->shouldReceive('createStream')
        ->once()
        ->with(json_encode($expectedParams, JSON_PRESERVE_ZERO_FRACTION))
        ->andReturn($this->stream);

    $this->request->shouldReceive('withBody')
        ->once()
        ->andReturn($this->request);

    $this->httpClient->shouldReceive('sendRequest')
        ->once()
        ->andReturn($this->response);

    $this->response->shouldReceive('getBody')
        ->once()
        ->andReturn($this->stream);

    $this->response->shouldReceive('getStatusCode')
        ->once()
        ->andReturn(200);

    $this->stream->shouldReceive('__toString')
        ->once()
        ->andReturn(json_encode($responseData));

    $result = $this->search->query($indexName, $query, ['mode' => 'nonsense']);

    expect($result)->toBe($responseData);
});

test('Search::query nests fields inside the query clause', function () {
    $indexName = 'test-index';
    $query = 'test query';

    $expectedParams = [
        'query' => [
            'fuzzy' => [
                'ctx' => $query,
                'fields' => ['title' => 2, 'body' => 1],
            ]
        ],
    ];

    $responseData = ['data' => ['hits' => []]];

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
        ->andReturn($this->request);

    $this->streamFactory->shouldReceive('createStream')
        ->once()
        ->with(json_encode($expectedParams, JSON_PRESERVE_ZERO_FRACTION))
        ->andReturn($this->stream);

    $this->request->shouldReceive('withBody')
        ->once()
        ->andReturn($this->request);

    $this->httpClient->shouldReceive('sendRequest')
        ->once()
        ->andReturn($this->response);

    $this->response->shouldReceive('getBody')
        ->once()
        ->andReturn($this->stream);

    $this->response->shouldReceive('getStatusCode')
        ->once()
        ->andReturn(200);

    $this->stream->shouldReceive('__toString')
        ->once()
        ->andReturn(json_encode($responseData));

    $result = $this->search->query($indexName, $query, [
        'fields' => ['title' => 2, 'body' => 1],
    ]);

    expect($result)->toBe($responseData);
});

test('Search::query forwards an array query verbatim', function () {
    $indexName = 'test-index';
    $query = [
        [
            'occur' => 'mustnot',
            'term' => ['ctx' => 'status:draft', 'fields' => 'status'],
        ],
        [
            'occur' => 'should',
            'more-like-this' => ['ctx' => '1a2b3c'],
        ],
    ];

    $expectedParams = [
        'query' => $query,
        'index_weighting' => 1.5,
        'time_decay_field' => 'published_at',
        'minimum_number_should_match' => 1,
    ];

    $responseData = ['data' => ['hits' => []]];

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
        ->andReturn($this->request);

    $this->streamFactory->shouldReceive('createStream')
        ->once()
        ->with(json_encode($expectedParams, JSON_PRESERVE_ZERO_FRACTION))
        ->andReturn($this->stream);

    $this->request->shouldReceive('withBody')
        ->once()
        ->andReturn($this->request);

    $this->httpClient->shouldReceive('sendRequest')
        ->once()
        ->andReturn($this->response);

    $this->response->shouldReceive('getBody')
        ->once()
        ->andReturn($this->stream);

    $this->response->shouldReceive('getStatusCode')
        ->once()
        ->andReturn(200);

    $this->stream->shouldReceive('__toString')
        ->once()
        ->andReturn(json_encode($responseData));

    $result = $this->search->query($indexName, $query, [
        'index_weighting' => 1.5,
        'time_decay_field' => 'published_at',
        'minimum_number_should_match' => 1,
    ]);

    expect($result)->toBe($responseData);
});

test('Search::query places occur beside the mode key inside the query object', function () {
    $indexName = 'test-index';
    $query = 'test query';

    $expectedParams = [
        'query' => [
            'exact' => ['ctx' => $query],
            'occur' => 'must',
        ]
    ];

    $responseData = ['data' => ['hits' => []]];

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
        ->andReturn($this->request);

    $this->streamFactory->shouldReceive('createStream')
        ->once()
        ->with(json_encode($expectedParams, JSON_PRESERVE_ZERO_FRACTION))
        ->andReturn($this->stream);

    $this->request->shouldReceive('withBody')
        ->once()
        ->andReturn($this->request);

    $this->httpClient->shouldReceive('sendRequest')
        ->once()
        ->andReturn($this->response);

    $this->response->shouldReceive('getBody')
        ->once()
        ->andReturn($this->stream);

    $this->response->shouldReceive('getStatusCode')
        ->once()
        ->andReturn(200);

    $this->stream->shouldReceive('__toString')
        ->once()
        ->andReturn(json_encode($responseData));

    $result = $this->search->query($indexName, $query, [
        'mode' => 'exact',
        'occur' => 'must',
    ]);

    expect($result)->toBe($responseData);
});

test('Search::query rejects an unrecognised occur mode', function () {
    expect(fn() => $this->search->query('test-index', 'test query', ['occur' => 'maybe']))
        ->toThrow(SearchcraftException::class, 'occur must be one of: should, must, mustnot');
});

test('Search::query rejects clause-level options alongside an array query', function () {
    $arrayQuery = [['occur' => 'must', 'fuzzy' => ['ctx' => 'test']]];

    expect(fn() => $this->search->query('test-index', $arrayQuery, ['fields' => 'title']))
        ->toThrow(SearchcraftException::class, "The 'fields' option applies to string queries only");

    expect(fn() => $this->search->query('test-index', $arrayQuery, ['occur' => 'must']))
        ->toThrow(SearchcraftException::class, "The 'occur' option applies to string queries only");
});

test('Search::federatedQuery supports occur on a string query', function () {
    $federationName = 'test-federation';
    $query = 'test query';

    $expectedParams = [
        'query' => [
            'fuzzy' => ['ctx' => $query],
            'occur' => 'mustnot',
        ],
        'index_weighting' => 2.0,
    ];

    $responseData = ['data' => ['hits' => []]];

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('POST', $this->apiEndpoint . "/federation/{$federationName}/search")
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
        ->andReturn($this->request);

    $this->streamFactory->shouldReceive('createStream')
        ->once()
        ->with(json_encode($expectedParams, JSON_PRESERVE_ZERO_FRACTION))
        ->andReturn($this->stream);

    $this->request->shouldReceive('withBody')
        ->once()
        ->andReturn($this->request);

    $this->httpClient->shouldReceive('sendRequest')
        ->once()
        ->andReturn($this->response);

    $this->response->shouldReceive('getBody')
        ->once()
        ->andReturn($this->stream);

    $this->response->shouldReceive('getStatusCode')
        ->once()
        ->andReturn(200);

    $this->stream->shouldReceive('__toString')
        ->once()
        ->andReturn(json_encode($responseData));

    $result = $this->search->federatedQuery($federationName, $query, [
        'occur' => 'mustnot',
        'index_weighting' => 2.0,
    ]);

    expect($result)->toBe($responseData);
});

test('Search::federatedSearchSummary posts to the federation summary route and asks for an event stream', function () {
    $sse = "event: metadata\ndata: {\"results_count\":2,\"cached\":false}\n\n"
        . "event: delta\ndata: {\"content\":\"Two reports cover the count.\"}\n\n"
        . "event: done\ndata: {\"results_count\":2}\n\n";
    $recorder = new RecordingHttpClient(200, $sse, ['Content-Type' => 'text/event-stream; charset=utf-8']);

    $captured = [];
    $events = $recorder->api(Search::class)->federatedSearchSummary(
        'news',
        'election results',
        ['limit' => 5, 'facets' => false],
        function (string $event, $data) use (&$captured) {
            $captured[] = $event;
        }
    );

    $request = $recorder->lastRequest();
    expect($recorder->requests)->toHaveCount(1);
    expect($request->getMethod())->toBe('POST');
    expect((string) $request->getUri())->toBe('http://engine.test/federation/news/search/summary');
    expect($request->getHeaderLine('Accept'))->toBe('text/event-stream');
    expect($request->getHeaderLine('Authorization'))->toBe('read-key');
    expect($request->getHeaderLine('Content-Type'))->toBe('application/json');
    expect(json_decode((string) $request->getBody(), true))->toBe([
        'query' => ['fuzzy' => ['ctx' => 'election results']],
        'limit' => 5,
        'facets' => false,
    ]);

    expect($events)->toBe([
        ['event' => 'metadata', 'data' => ['results_count' => 2, 'cached' => false]],
        ['event' => 'delta', 'data' => ['content' => 'Two reports cover the count.']],
        ['event' => 'done', 'data' => ['results_count' => 2]],
    ]);
    expect($captured)->toBe(['metadata', 'delta', 'done']);
});

test('Search::searchSummary asks for an event stream and never prefers JSON', function () {
    $recorder = new RecordingHttpClient(200, "event: done\ndata: {\"results_count\":0}\n\n");

    $recorder->api(Search::class)->searchSummary('products', 'smartphone');

    $request = $recorder->lastRequest();
    expect($request->getMethod())->toBe('POST');
    expect((string) $request->getUri())->toBe('http://engine.test/index/products/search/summary');
    expect($request->getHeader('Accept'))->toBe(['text/event-stream']);
    expect($request->getHeaderLine('Accept'))->not->toContain('application/json');
});

test('Search::federatedSearchSummary raises the engine error before any event', function () {
    $recorder = new RecordingHttpClient(401, json_encode([
        'status' => 401,
        'data' => 'Unauthorized',
    ]));
    $captured = [];

    try {
        $recorder->api(Search::class)->federatedSearchSummary(
            'news',
            'election results',
            [],
            function (string $event) use (&$captured) {
                $captured[] = $event;
            }
        );
        expect(false)->toBeTrue('Expected a SearchcraftException to be thrown');
    } catch (SearchcraftException $e) {
        expect($e->getCode())->toBe(401);
        expect($e->getMessage())->toBe('Unauthorized');
    }

    expect($captured)->toBe([]);
});

test('Search::federatedSearchSummary checks limit before sending', function () {
    $recorder = new RecordingHttpClient();

    expect(fn () => $recorder->api(Search::class)->federatedSearchSummary('news', 'x', ['limit' => 0]))
        ->toThrow(SearchcraftException::class, 'limit must be a positive integer');
    expect($recorder->requests)->toBe([]);
});

test('Search::query builds a semantic clause from a string query', function () {
    $responseData = [
        'status' => 200,
        'data' => [
            'hits' => [],
            'count' => 37,
            'time_taken' => 0.214,
            'semantic' => [
                'original_query' => 'tom hanks movies',
                'detected_intent' => 'The user wants films starring Tom Hanks.',
                'bm25_keywords' => ['Forrest Gump', 'Cast Away'],
                'intent_cached' => false,
            ],
        ],
    ];
    $recorder = new RecordingHttpClient(200, json_encode($responseData));

    $result = $recorder->api(Search::class)->query('movies', 'tom hanks movies', [
        'mode' => 'semantic',
        'occur' => 'must',
        'limit' => 10,
    ]);

    $request = $recorder->lastRequest();
    expect((string) $request->getUri())->toBe('http://engine.test/index/movies/search');
    expect($request->getHeaderLine('Authorization'))->toBe('read-key');
    expect(json_decode((string) $request->getBody(), true))->toBe([
        'query' => [
            'semantic' => ['ctx' => 'tom hanks movies'],
            'occur' => 'must',
        ],
        'limit' => 10,
    ]);
    expect($result)->toBe($responseData);
});

test('Search::query forwards facets and facet_depth unchanged', function () {
    $recorder = new RecordingHttpClient(200, json_encode([
        'status' => 200,
        'data' => ['hits' => [], 'count' => 7, 'time_taken' => 0.0004],
    ]));

    $result = $recorder->api(Search::class)->query(
        'products',
        ['exact' => ['ctx' => 'category:/fantasy']],
        ['limit' => 1, 'facets' => false, 'facet_depth' => 2]
    );

    // facet_depth 2 is not something the engine accepts, but the client
    // leaves that check to the engine and sends the value as given.
    expect((string) $recorder->lastRequest()->getBody())->toBe(
        '{"query":{"exact":{"ctx":"category:\/fantasy"}},"limit":1,"facets":false,"facet_depth":2}'
    );
    expect($result['data'])->not->toHaveKey('facets');
});

test('Search::federatedQuery forwards a semantic clause and facet options verbatim', function () {
    $query = [
        ['semantic' => ['ctx' => 'movies about a man who loses his memory']],
        ['occur' => 'must', 'exact' => ['ctx' => 'category:/movies']],
    ];
    $facets = [['category' => [['path' => '/movies', 'count' => 15]]]];
    $recorder = new RecordingHttpClient(200, json_encode([
        'status' => 200,
        'data' => ['hits' => [], 'count' => 15, 'time_taken' => 0.002, 'facets' => $facets],
    ]));

    $result = $recorder->api(Search::class)->federatedQuery('news', $query, ['facet_depth' => 1]);

    $request = $recorder->lastRequest();
    expect((string) $request->getUri())->toBe('http://engine.test/federation/news/search');
    expect(json_decode((string) $request->getBody(), true))->toBe([
        'query' => $query,
        'facet_depth' => 1,
    ]);
    expect($result['data']['facets'])->toBe($facets);
});

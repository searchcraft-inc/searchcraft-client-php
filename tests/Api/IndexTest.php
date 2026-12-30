<?php

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Searchcraft\Api\Index;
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

    $this->index = new Index(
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

test('Index::listIndexes', function () {
    $responseData = ['indexes' => []];
    $responseJson = json_encode($responseData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('GET', $this->apiEndpoint . "/index")
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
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

    $result = $this->index->listIndexes();

    expect($result)->toBe($responseData);
});

test('Index::getIndex', function () {
    $indexName = 'test-index';
    $responseData = ['name' => $indexName, 'config' => []];
    $responseJson = json_encode($responseData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('GET', $this->apiEndpoint . "/index/{$indexName}")
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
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

    $result = $this->index->getIndex($indexName);

    expect($result)->toBe($responseData);
});

test('Index::getIndexStats', function () {
    $indexName = 'test-index';
    $responseData = ['name' => $indexName, 'document_count' => 100, 'size' => 1024];
    $responseJson = json_encode($responseData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('GET', $this->apiEndpoint . "/index/{$indexName}/stats")
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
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

    $result = $this->index->getIndexStats($indexName);

    expect($result)->toBe($responseData);
});

test('Index::getCapabilities', function () {
    $indexName = 'test-index';
    $responseData = [
        'ai' => [
            'enabled' => true,
            'searchSummaryConfigured' => true,
            'llmProviderConfigured' => true,
            'llmModelConfigured' => true,
        ],
    ];
    $responseJson = json_encode($responseData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('GET', $this->apiEndpoint . "/index/{$indexName}/capabilities")
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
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

    $result = $this->index->getCapabilities($indexName);

    expect($result)->toBe($responseData);
});

test('Index::createIndex', function () {
    $indexName = 'new-index';
    $options = [
        'schema' => [
            'title' => 'text',
            'description' => 'text',
        ]
    ];

    $responseData = ['name' => $indexName, 'schema' => $options['schema']];
    $responseJson = json_encode($responseData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('POST', $this->apiEndpoint . "/index")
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

    $result = $this->index->createIndex($indexName, $options);

    expect($result)->toBe($responseData);
});

test('Index::updateIndex', function () {
    $indexName = 'test-index';
    $options = [
        'schema' => [
            'title' => 'text',
            'description' => 'text',
            'tags' => 'text'
        ]
    ];

    $responseData = ['name' => $indexName, 'schema' => $options['schema']];
    $responseJson = json_encode($responseData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('PUT', $this->apiEndpoint . "/index/{$indexName}")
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

    $result = $this->index->updateIndex($indexName, $options);

    expect($result)->toBe($responseData);
});

test('Index::patchIndex', function () {
    $indexName = 'test-index';
    $options = [
        'search_fields' => ['title', 'description'],
        'weight_multipliers' => ['title' => 3, 'description' => 1]
    ];

    $responseData = ['name' => $indexName, 'config' => array_merge(['schema' => []], $options)];
    $responseJson = json_encode($responseData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('PATCH', $this->apiEndpoint . "/index/{$indexName}")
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

    $result = $this->index->patchIndex($indexName, $options);

    expect($result)->toBe($responseData);
});

test('Index::deleteIndex', function () {
    $indexName = 'test-index';

    $responseData = ['status' => 'success', 'message' => 'Index deleted'];
    $responseJson = json_encode($responseData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('DELETE', $this->apiEndpoint . "/index/{$indexName}")
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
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

    $result = $this->index->deleteIndex($indexName);

    expect($result)->toBe($responseData);
});

test('Index::getStats gets /index/stats for all indexes', function () {
    $responseData = [
        'index_count' => 2,
        'total_document_count' => 30,
        'indices' => [
            ['first-index' => ['document_count' => 10]],
            ['second-index' => ['document_count' => 20]],
        ],
    ];
    $responseJson = json_encode($responseData);

    $this->requestFactory->shouldReceive('createRequest')
        ->once()
        ->with('GET', $this->apiEndpoint . '/index/stats')
        ->andReturn($this->request);

    $this->request->shouldReceive('withHeader')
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

    $result = $this->index->getStats();

    expect($result)->toBe($responseData);
});

test('Index::createIndex and patchIndex send the ai block, including intent_detection_model, unchanged', function () {
    $ai = [
        'llm_provider' => 'bedrock',
        'llm_region' => 'us-east-1',
        'intent_detection_model' => 'global.anthropic.claude-haiku-4-5-20251001-v1:0',
        'search_summary' => ['model' => 'global.anthropic.claude-haiku-4-5-20251001-v1:0'],
    ];
    $recorder = new RecordingHttpClient(200, json_encode(['status' => 200, 'data' => 'ok']));
    $index = $recorder->api(Index::class, 'admin-key');

    $index->createIndex('movies', ['search_fields' => ['title'], 'ai_enabled' => true, 'ai' => $ai]);
    $index->patchIndex('movies', ['ai_enabled' => true, 'ai' => $ai]);

    [$create, $patch] = $recorder->requests;
    expect($create->getMethod())->toBe('POST');
    expect((string) $create->getUri())->toBe('http://engine.test/index');
    expect(json_decode((string) $create->getBody(), true))->toBe([
        'index' => ['name' => 'movies', 'search_fields' => ['title'], 'ai_enabled' => true, 'ai' => $ai],
    ]);
    expect($patch->getMethod())->toBe('PATCH');
    expect((string) $patch->getUri())->toBe('http://engine.test/index/movies');
    expect(json_decode((string) $patch->getBody(), true))->toBe(['ai_enabled' => true, 'ai' => $ai]);
});

test('Index::getCapabilities returns the semantic search flags', function () {
    $responseData = [
        'status' => 200,
        'data' => [
            'ai' => [
                'enabled' => true,
                'searchSummaryConfigured' => false,
                'llmProviderConfigured' => true,
                'llmModelConfigured' => false,
                'semanticSearchConfigured' => true,
                'intentDetectionModelConfigured' => true,
            ],
        ],
    ];
    $recorder = new RecordingHttpClient(200, json_encode($responseData));
    $index = $recorder->api(Index::class);

    expect($index->getCapabilities('movies'))->toBe($responseData);
    expect((string) $recorder->lastRequest()->getUri())->toBe('http://engine.test/index/movies/capabilities');
});

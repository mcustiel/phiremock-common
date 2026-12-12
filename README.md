# Phiremock Common

Phiremock Common is the shared foundation of [Phiremock Server](https://github.com/mcustiel/phiremock-server) and [Phiremock Client](https://github.com/mcustiel/phiremock-client). It defines the domain model used to represent Phiremock expectations and provides the converters that translate expectations between their JSON representation and typed PHP objects.

Phiremock Server reads expectations from files and from its REST API; Phiremock Client builds requests to configure the server. Both need to understand exactly the same expectation format, so the model and the serialization rules live here. Phiremock Common does not start a server or send HTTP requests; it is the shared model and conversion layer used by the tools that do. You only need to use this package directly when you are building a custom integration, an extension, or a Phiremock-compatible tool.

Phiremock Common gives you:

* Expectation parsing and serialization for both Phiremock V1 and V2 formats.
* A typed domain model for expectations, request conditions, responses and scenarios.
* All Phiremock condition matchers, including `isSameJsonObject` and `jsonContains`.
* Support for HTTP responses, proxied responses, binary bodies, JSON bodies, delays and scenario state changes.
* Converters for scenario state information and state conditions.
* PSR-7 stream support for response bodies.

[![Version](https://img.shields.io/packagist/v/mcustiel/phiremock-common)](https://packagist.org/packages/mcustiel/phiremock-common)
[![CI](https://github.com/mcustiel/phiremock-common/actions/workflows/ci.yml/badge.svg)](https://github.com/mcustiel/phiremock-common/actions/workflows/ci.yml)
[![Packagist Downloads](https://img.shields.io/packagist/dm/mcustiel/phiremock-common)](https://packagist.org/packages/mcustiel/phiremock-common)

## Installation

Phiremock Common is usually installed automatically as a dependency of Phiremock Server or Phiremock Client. If you are building something on top of it, install it with Composer:

```bash
composer require mcustiel/phiremock-common
```

Phiremock Common requires PHP 8.3 or newer. It uses PSR-7 streams from `laminas/laminas-diactoros` to represent response bodies.

## How it works

Phiremock describes expectations as JSON documents. For example, an expectation states that a `GET` request to a given URL must receive a particular response, optionally changing a scenario state or delaying the response.

Phiremock Common converts those documents in both directions:

```text
JSON expectation  <-->  PHP array  <-->  Domain objects
```

The rest of Phiremock works with domain objects, while files and the REST API use JSON. The converters are the bridge between the two, and the source of truth for the accepted format.

A typical integration reads a JSON document, asks Phiremock Common to locate the right converter for its version, and receives an `Expectation` object:

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use Mcustiel\Phiremock\Factory;

$factory = new Factory();

$config = json_decode(file_get_contents('example-v2.json'), true);

$expectation = $factory
    ->createArrayToExpectationConverterLocator()
    ->locate($config)
    ->convert($config);
```

The locator chooses the V2 converter when the document contains `"version": "2"`, the V1 converter when it contains `"version": "1"`, and also defaults to V1 when no version is present.

### Reading the parsed expectation

Once converted, every part of the expectation is available through typed objects:

```php
$expectation->getVersion()->asString();          // "2"
$expectation->getScenarioName()->asString();     // "potato"
$expectation->getPriority()->asInt();            // 1

$request = $expectation->getRequest();
$request->getMethod()->getValue()->asString();   // "GET"
$request->getUrl()->getValue()->asString();      // "/some/thing"
$request->getScenarioState()->asString();        // "Scenario.START"

$response = $expectation->getResponse();
$response->isHttpResponse();                     // true
$response->getStatusCode()->asInt();             // 200
$response->getBody()->asString();                // "Hello world!"
$response->getNewScenarioState()->asString();    // "tomato"
```

Optional parts are exposed through `has...()` methods, such as `$expectation->hasPriority()`, `$request->hasHeaders()` or `$response->hasDelayMillis()`.

### Serializing an expectation

The reverse conversion turns domain objects into a JSON-compatible array:

```php
$array = $factory
    ->createExpectationToArrayConverterLocator()
    ->locate($expectation)
    ->convert($expectation);

echo json_encode($array, JSON_PRETTY_PRINT);
```

The resulting array uses the canonical shape of the selected format. Known sections are present, defaults such as the priority are filled in, and sections that were not configured are represented as `null`. This means a document loaded from disk and serialized again may contain more keys than the original, but it describes the same expectation.

### Working with V1 expectations

V1 documents work the same way. The locator detects the format automatically:

```php
$config = json_decode(file_get_contents('example-v1.json'), true);

$expectation = $factory
    ->createArrayToExpectationConverterLocator()
    ->locate($config)
    ->convert($config);
```

## Expectation formats

Phiremock Common supports two expectation formats. Both are available in this repository as [`example-v1.json`](example-v1.json) and [`example-v2.json`](example-v2.json), and both are covered by the test suite.

### V2 format (recommended)

```json
{
    "version": "2",
    "scenarioName": "potato",
    "on": {
        "scenarioStateIs": "Scenario.START",
        "method": { "isSameString": "GET" },
        "url": { "isEqualTo": "/some/thing" },
        "headers": {
            "Content-Type": { "isEqualTo": "text/plain" }
        }
    },
    "then": {
        "newScenarioState": "tomato",
        "response": {
            "statusCode": 200,
            "body": "Hello world!",
            "headers": {
                "Content-Type": "text/plain"
            }
        }
    },
    "priority": 1
}
```

V2 groups request conditions under `on` and the outcome under `then`. This is the format used by current versions of Phiremock Server and Phiremock Client.

### V1 format (legacy)

```json
{
    "scenarioName": "potato",
    "scenarioStateIs": "Scenario.START",
    "newScenarioState": "tomato",
    "request": {
        "method": "GET",
        "url": {
            "isEqualTo": "/some/thing"
        },
        "headers": {
            "Content-Type": {
                "isEqualTo": "text/plain"
            }
        }
    },
    "response": {
        "statusCode": 200,
        "body": "Hello world!",
        "headers": {
            "Content-Type": "text/plain"
        }
    },
    "priority": 1
}
```

V1 keeps request conditions under `request`, the response under `response`, and scenario information at the top level. It remains supported so that old expectation files and clients keep working.

### Priorities

An expectation can have a non-negative integer `priority`. The default priority is `0`, and higher numbers take precedence when more than one expectation matches the same request.

### Where each option lives

| Concept | V1 | V2 |
| --- | --- | --- |
| Format version | `version` (optional) | `version` (required, `"2"`) |
| Request conditions | `request` | `on` |
| HTTP response | `response` | `then.response` |
| Proxy target | `proxyTo` at the top level | `then.proxyTo` |
| Current scenario state | `scenarioStateIs` at the top level | `on.scenarioStateIs` |
| New scenario state | `newScenarioState` at the top level | `then.newScenarioState` |
| Response delay | `response.delayMillis` | `then.delayMillis` |

## Request conditions

The following conditions can be used to decide whether an expectation matches an incoming request:

| Condition | V1 | V2 | Description |
| --- | --- | --- | --- |
| `method` | String | Matcher object | HTTP method. V2 allows `isSameString` and `matches`. Supported methods are `GET`, `POST`, `PUT`, `DELETE`, `PATCH`, `FETCH`, `OPTIONS`, `HEAD`, `LINK` and `QUERY`. |
| `url` | Matcher object | Matcher object | Request URL. Allows `isEqualTo`, `isSameString`, `contains` and `matches`. |
| `body` | Matcher object | Matcher object | Request body. Supports all matchers, including the JSON matchers. |
| `headers` | Map of matchers | Map of matchers | One condition per header name. |
| `formData` | Map of matchers | Map of matchers | One condition per form field name. |
| `jsonPath` | Not available | Map of matchers | One condition per JSON path. |
| `scenarioStateIs` | String | String | Expectation only matches in the given scenario state. |

A condition object always contains exactly one matcher name and its expected value:

```json
{
    "url": { "isEqualTo": "/some/thing" }
}
```

### JSON path conditions

V2 can inspect values inside a JSON request body without requiring the whole body to match. Paths use dot notation and array indexes are written as numbers:

```json
{
    "version": "2",
    "on": {
        "method": { "isSameString": "POST" },
        "jsonPath": {
            "user.address.zipCode": { "isEqualTo": "12345" },
            "user.roles.0": { "isEqualTo": "admin" }
        }
    },
    "then": {
        "response": { "statusCode": 201 }
    }
}
```

JSON path values can be strings, numbers or booleans. `isEqualTo` preserves the value type, so `{ "isEqualTo": 10 }` does not match the string `"10"`.

## Condition matchers

| Matcher | Applies to | Description |
| --- | --- | --- |
| `contains` | Strings | The request value contains the configured substring. |
| `isEqualTo` | Strings and scalars | The request value is strictly equal to the configured value. Case sensitive. |
| `isSameString` | Strings | The request value is equal to the configured value, ignoring case. |
| `matches` | Strings | The request value matches the configured PCRE regular expression. |
| `isSameJsonObject` | JSON | The request body is structurally equal to the configured JSON. Object key order is ignored, but values and types must match exactly. |
| `jsonContains` | JSON | The request body contains the configured JSON. Extra keys and array elements are allowed; configured keys, values and container types must be present. |

```json
{
    "body": {
        "isSameJsonObject": "{\"name\": \"potato\", \"enabled\": true}"
    }
}
```

```json
{
    "body": {
        "jsonContains": "{\"user\": {\"roles\": {\"admin\": true}}}"
    }
}
```

Matchers are validated by the condition they are used in. For example, JSON matchers are rejected for URLs, and HTTP methods accept only `isSameString` and `matches`.

All condition values must be strings, except JSON path values, which may be strings, numbers or booleans. JSON matchers receive the JSON document as a string, as shown above.

## Responses

An expectation can produce an HTTP response or proxy the request to another service.

### HTTP responses

```json
{
    "then": {
        "response": {
            "statusCode": 200,
            "body": "Hello world!",
            "headers": {
                "Content-Type": "text/plain"
            }
        }
    }
}
```

`statusCode` defaults to `200` when it is omitted and must be a valid HTTP status code between `100` and `599`. The body can be a string or a JSON value: when an object or array is provided, it is encoded to JSON automatically. Headers are a simple map of header names to values. When no `response` is configured, and the expectation does not proxy the request, an empty `200` response is used.

### Binary responses

To return binary content, encode it in base64 and prefix it with `phiremock.base64:`. The response body is stored as a binary body and decoded when needed:

```json
{
    "then": {
        "response": {
            "statusCode": 200,
            "body": "phiremock.base64:R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==",
            "headers": {
                "Content-Type": "image/gif"
            }
        }
    }
}
```

### Delayed responses

Use `delayMillis` to simulate network latency. The value is a non-negative integer expressed in milliseconds:

```json
{
    "then": {
        "delayMillis": 30000,
        "response": {
            "statusCode": 200
        }
    }
}
```

Remember that V1 expects the delay inside `response`, while V2 expects it inside `then`, next to `response`.

### Proxied responses

A proxied response forwards the request to another URL and returns the real response:

```json
{
    "then": {
        "proxyTo": "http://your.real.service/some/path"
    }
}
```

In V1 the same option is written as a top-level `proxyTo` key, next to `request`.

### Scenario state changes

An expectation can move a scenario to a new state when it matches. This requires a `scenarioName` and a `newScenarioState`:

```json
{
    "version": "2",
    "scenarioName": "potato",
    "on": {
        "scenarioStateIs": "Scenario.START",
        "method": { "isSameString": "POST" },
        "url": { "isEqualTo": "/some/thing" }
    },
    "then": {
        "newScenarioState": "tomato",
        "response": { "statusCode": 201 }
    }
}
```

The initial state of every scenario is `Scenario.START`. Once the expectation above matches, the scenario moves to `tomato`, and expectations that require `tomato` start matching instead.

## Scenario state helpers

Besides full expectations, Phiremock Common can convert the smaller documents used to inspect and reset scenario state.

```php
use Mcustiel\Phiremock\Factory;

$factory = new Factory();
$utils = $factory->createV1UtilsFactory();

$stateInfo = $utils->createArrayToScenarioStateInfoConverter()->convert([
    'scenarioName' => 'potato',
    'scenarioState' => 'tomato',
]);

$stateInfo->getScenarioName()->asString();   // "potato"
$stateInfo->getScenarioState()->asString();  // "tomato"
```

The reverse conversion produces the same array shape:

```php
$array = $utils->createScenarioStateInfoToArrayConverter()->convert($stateInfo);
// ['scenarioName' => 'potato', 'scenarioState' => 'tomato']
```

State conditions use `scenarioStateIs` instead of `scenarioState`:

```php
$stateConditions = $utils->createArrayToStateConditionsConverter()->convert([
    'scenarioName' => 'potato',
    'scenarioStateIs' => 'Scenario.START',
]);

$stateConditions->getScenarioName()->asString();     // "potato"
$stateConditions->getScenarioStateIs()->asString();  // "Scenario.START"
```

The V1 and V2 utility factories expose the same methods.

## Using converters directly

When you already know the format version, you can skip the locators and use the V1 or V2 utility factory directly:

```php
$utils = $factory->createV2UtilsFactory();

$expectation = $utils->createArrayToExpectationConverter()->convert($config);
$conditions = $utils->createArrayToRequestConditionConverter()->convert($config['on']);
$response = $utils->createArrayToHttpResponseConverter()->convert($config['then']);
```

The utility factory provides converters for expectations, request conditions, responses, scenario state information and state conditions. Most of them have a matching reverse converter:

| Array to domain object | Domain object to array |
| --- | --- |
| `createArrayToExpectationConverter()` | `createExpectationToArrayConverter()` |
| `createArrayToRequestConditionConverter()` | `createRequestConditionToArrayConverter()` |
| `createArrayToHttpResponseConverter()` | `createHttpResponseToArrayConverter()` |
| `createArrayToProxyResponseConverter()` | `createProxyResponseToArrayConverter()` |
| `createArrayToScenarioStateInfoConverter()` | `createScenarioStateInfoToArrayConverter()` |

There are also dedicated response converters for HTTP responses and proxied responses, so you can convert the exact response type you need. State conditions are converted from arrays only; they have no reverse converter.

Note that the V1 and V2 converters expect different input shapes. V1 request converters expect the whole V1 expectation document because the conditions live under `request` and `scenarioStateIs` lives at the top level. V1 response converters also expect the whole document because `newScenarioState` and `proxyTo` live outside `response`. V2 request converters expect the `on` object, and V2 response converters expect the `then` object.

## Additional helpers

The `Mcustiel\Phiremock\Common` namespace also contains a few utilities shared by the converters:

* `BodyHelper::getBodyObject()` creates a `Body` from a string and automatically returns a `BinaryBody` when the value starts with `phiremock.base64:`.
* `StringStream` is a PSR-7 stream backed by an in-memory string, used by `Body::asStream()`.
* `FileSystem::getRealPath()` resolves relative paths and normalizes directory separators, including paths whose final segments do not exist yet.
* `ArraysHelper` provides the recursive comparison helpers used by the JSON matchers.

## Domain model overview

The most important classes live under `Mcustiel\Phiremock\Domain`:

* `Expectation` holds a `Conditions` object, a `Response`, an optional `ScenarioName`, an optional `Priority` and a `Version`.
* `Conditions` holds the optional method, URL, body, headers, form data, scenario state and JSON path conditions.
* `HttpResponse` and `ProxyResponse` are the two response types. Both extend `Response`, which also carries the optional delay and new scenario state.
* `Condition` objects such as `MethodCondition`, `UrlCondition`, `BodyCondition`, `HeaderCondition`, `FormFieldCondition`, `JsonPathCondition` and `BinaryBodyCondition` wrap a matcher. `BinaryBodyCondition` accepts only `isEqualTo`.
* Matchers include `Contains`, `Equals`, `CaseInsensitiveEquals`, `RegExp`, `JsonEquals` and `JsonContains`. JSON matchers use the `Json` value object, which validates and decodes the configured JSON. `MatcherFactory` creates matchers from a matcher name and also exposes static helpers such as `equalsTo()`, `contains()`, `matches()`, `sameString()`, `jsonEquals()` and `jsonContains()`.
* HTTP value objects such as `StatusCode`, `Body`, `BinaryBody`, `JsonBody`, `HeadersCollection`, `Method`, `Uri` and `Url` expose typed accessors such as `asString()` and `asInt()`, and validate their input where applicable. `JsonBody` JSON-encodes a PHP value, which is what the converters do automatically for array or object response bodies.
* Option value objects such as `Delay`, `Priority`, `ScenarioName` and `ScenarioState` validate configuration values.
* Convenience factories such as `StatusCode::createDefault()`, `Body::createEmpty()`, `HttpResponse::createEmpty()`, `Delay::createDefault()`, `Priority::createDefault()`, `ScenarioState::createInitial()` and `Method::get()`, `Method::post()`, `Method::put()` and others provide common defaults.

`Body` objects expose both `asString()` and `asStream()`, so they can be used directly with PSR-7 responses.

## Extending the library

Both the V1 and V2 utility factories implement `Mcustiel\Phiremock\Common\UtilsFactory`. If you need different converters, you can extend the factories and plug them into your own factory:

```php
<?php

use Mcustiel\Phiremock\Common\Utils\V2\Factory as V2Factory;
use Mcustiel\Phiremock\Factory;

class MyV2UtilsFactory extends V2Factory
{
    // Override any create...() method with your own implementation.
}

class MyFactory extends Factory
{
    public function createV2UtilsFactory(): V2Factory
    {
        return new MyV2UtilsFactory();
    }
}
```

The same pattern applies to `createV1UtilsFactory()`. The locators created by `Factory` use these factories, so overriding a factory method affects every conversion that goes through the locators.

## Development

Clone the repository and install the dependencies:

```bash
composer install
```

Run the test suite:

```bash
vendor/bin/phpunit
```

The project follows the coding standard configured in `.php-cs-fixer.dist.php`. If you have PHP-CS-Fixer installed, run:

```bash
php-cs-fixer fix
```

Continuous integration runs the unit tests against PHP 8.3, 8.4 and 8.5.

## See also

* [Phiremock Server](https://github.com/mcustiel/phiremock-server) - the HTTP mocking server.
* [Phiremock Client](https://github.com/mcustiel/phiremock-client) - the PHP client for Phiremock Server.
* [Phiremock Codeception Extension](https://github.com/mcustiel/phiremock-codeception-extension) - Codeception integration.
* [Phiremock Codeception Module](https://github.com/mcustiel/phiremock-codeception-module) - alternative Codeception module.

## Contributing

Pull requests are welcome. Please run the tests and the coding standard fixer before submitting a change, and update this documentation when you change the public behavior.

## License

Phiremock Common is released under the GPL-3.0-or-later license. See [LICENSE](LICENSE) for the full text.

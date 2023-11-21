<?php

namespace Fleetbase\LocoNav;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

/**
 * Class LocoNav.
 *
 * API wrapper for LocoNav.
 */
class LocoNav
{
    /**
     * Singleton instance of the LocoNav class.
     */
    protected static ?LocoNav $instance = null;

    /**
     * The adapter being used to make API calls on.
     */
    protected static ?LocoNavAdapter $adapter = null;

    /**
     * The resolvable LocoNav resource.
     */
    protected ?string $resolvable = null;

    /**
     * Determines if should resolve to a collection of resources.
     */
    protected bool $shouldResolveCollection = false;

    /**
     * @var string the access token for authentication
     */
    protected string $authToken;

    /**
     * @var string the base URL for the LocoNav API
     */
    protected string $baseUrl = 'https://marketplace.loconav.com';

    /**
     * LocoNav constructor.
     *
     * @param array $options optional configuration settings including 'auth_token' and 'base_url'
     */
    public function __construct(array $options = [])
    {
        $this->authToken = data_get($options, 'auth_token', config('loconav.auth_token'));
        $this->baseUrl   = data_get($options, 'base_url', config('loconav.base_url', $this->baseUrl));
    }

    /**
     * Returns a singleton instance of the LocoNav class, optionally initialized with a resource.
     *
     * @param array       $options optional configuration options for the instance
     * @param string|null $adapter optional name of the adapter class to initialize
     *
     * @return LocoNav the singleton instance of the LocoNav class
     */
    public static function instance(array $options = [], $adapter = null): LocoNav
    {
        static::$instance = new static($options);

        if ($adapter) {
            return static::$instance->use($adapter, $options);
        }

        return static::$instance;
    }

    /**
     * Initializes and returns an instance of the specified adapter.
     *
     * @param string $adapter the name of the resource class to initialize
     * @param array  $options optional configuration options for the adapter
     *
     * @return mixed the initialized resource instance
     */
    public static function use($adapter, array $options = [])
    {
        static::$adapter = new $adapter($options);

        return static::$adapter;
    }

    /**
     * Set the Resource which should be resolved from the API response.
     *
     * @param bool $asCollection - If should resolve to a collection of Resources
     *
     * @return \Fleetbase\LocoNav
     */
    public function setResolvable(string $resource, bool $asCollection = false): LocoNav
    {
        $this->resolvable              = $resource;
        $this->shouldResolveCollection = $asCollection;

        return $this;
    }

    /**
     * Make a GET request to LocoNav API.
     *
     * @param string $endpoint the API endpoint, if an array it will be treated as $params
     * @param array  $params   the query parameters
     *
     * @return array|LocoNavResource the response data
     *
     * @throws \Exception if the HTTP request fails
     */
    public function get($endpoint, array $params = [])
    {
        // if endpoint is the params
        if (is_array($endpoint) && empty($params)) {
            $params   = $endpoint;
            $endpoint = null;
        }

        return $this->request('GET', $endpoint, $params);
    }

    /**
     * Make a POST request to LocoNav API.
     *
     * @param string|array $endpoint the API endpoint, if an array it will be treated as $data
     * @param array        $data     the request payload
     *
     * @return array|LocoNavResource the response data
     *
     * @throws \Exception if the HTTP request fails
     */
    public function post($endpoint, array $data = [])
    {
        // if endpoint is the data
        if (is_array($endpoint) && empty($data)) {
            $data     = $endpoint;
            $endpoint = null;
        }

        return $this->request('POST', $endpoint, $data);
    }

    /**
     * Make a PATCH request to LocoNav API.
     *
     * @param string|array $endpoint the API endpoint, if an array it will be treated as $data
     * @param array        $data     the request payload
     *
     * @return array|LocoNavResource the response data
     *
     * @throws \Exception if the HTTP request fails
     */
    public function patch($endpoint, array $data = [])
    {
        // if endpoint is the data
        if (is_array($endpoint) && empty($data)) {
            $data     = $endpoint;
            $endpoint = null;
        }

        return $this->request('PATCH', $endpoint, $data);
    }

    /**
     * Make a PUT request to LocoNav API.
     *
     * @param string|array $endpoint the API endpoint, if an array it will be treated as $data
     * @param array        $data     the request payload
     *
     * @return array|LocoNavResource the response data
     *
     * @throws \Exception if the HTTP request fails
     */
    public function put($endpoint, array $data = [])
    {
        // if endpoint is the data
        if (is_array($endpoint) && empty($data)) {
            $data     = $endpoint;
            $endpoint = null;
        }

        return $this->request('PUT', $endpoint, $data);
    }


    /**
     * Make a DELETE request to LocoNav API.
     *
     * @param string $endpoint the API endpoint, if an array it will be treated as $params
     * @param array  $params   the query parameters
     *
     * @return array|LocoNavResource the response data
     *
     * @throws \Exception if the HTTP request fails
     */
    public function delete($endpoint, array $params = [])
    {
        // if endpoint is the params
        if (is_array($endpoint) && empty($params)) {
            $params   = $endpoint;
            $endpoint = null;
        }

        dd($endpoint, $params);

        return $this->request('DELETE', $endpoint, $params);
    }

    /**
     * Make an HTTP request to LocoNav API.
     *
     * @param string      $method   the HTTP method
     * @param string|null $endpoint the API endpoint
     * @param array       $data     the query parameters or request payload
     *
     * @return array|LocoNavResource the response data
     *
     * @throws \Exception if the HTTP request fails
     */
    private function request(string $method, string $endpoint = null, array $data = [])
    {
        $url = $this->baseUrl;

        if (static::$adapter instanceof LocoNavAdapter) {
            $url .= '/' . static::$adapter->endpoint($endpoint);
        } elseif (is_string($endpoint)) {
            $url .= '/' . $endpoint;
        }

        $headers = [
            'User-Authentication' => $this->authToken,
            // 'Admin-Authentication' => $this->adminAuthToken,
        ];

        if (empty($data)) {
            $response = Http::withHeaders($headers)->send($method, $url);
        } else {
            $response = Http::withHeaders($headers)->{$method}($url, $data);
        }

        if ($response instanceof \Illuminate\Http\Client\Response) {
            $json = $response->json();
            return $json;
        }

        throw new \Exception("HTTP request failed: {$response->status()} for {$url} - Response: {$response->body()}");
    }

    /**
     * Searches for a specified key within an array and any nested arrays, returning its associated value.
     *
     * This method first checks if the specified key exists in the provided array.
     * If found, it returns the associated value. If not found, it recursively searches
     * through any nested arrays for the specified key. If the key is still not found,
     * the method returns null.
     *
     * @param array $array the array to search
     * @param mixed $key   the key to look for within the array and any nested arrays
     *
     * @return mixed the value associated with the specified key, or null if the key is not found
     */
    protected static function getResponseUsingKey(array $array, $key)
    {
        // Check if the key exists in the current array
        if (array_key_exists($key, $array)) {
            return $array[$key];
        }

        // Recursively search through nested arrays
        foreach ($array as $value) {
            if (is_array($value)) {
                $result = static::getResponseUsingKey($value, $key);
                if ($result !== null) {
                    return $result;
                }
            }
        }

        // Return null if the key is not found
        return $array;
    }

    /**
     * Constructs a complete webhook URL using a base URL from configuration, a URI, and optional parameters.
     *
     * This method retrieves the base webhook URL from the application's configuration,
     * appends the given URI, and if provided, appends query parameters.
     *
     * @param string $uri    the URI to append to the base webhook URL
     * @param array  $params optional associative array of query parameters to append to the URL
     *
     * @return string the complete webhook URL
     */
    public static function webhookUrl(string $uri, array $params = []): string
    {
        $baseUri = config('LocoNav.webhook_url');

        // Ensure that there are no trailing or leading slashes that could result in a malformed URL
        $baseUri = rtrim($baseUri, '/');
        $uri     = ltrim($uri, '/');

        $completeUrl = $baseUri . '/' . $uri;

        // Append query parameters if provided
        if (!empty($params)) {
            $query = http_build_query($params);
            $completeUrl .= '?' . $query;
        }

        return $completeUrl;
    }
}

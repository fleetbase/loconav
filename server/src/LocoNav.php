<?php

namespace Fleetbase\Loconav;

use Fleetbase\Support\Utils;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Class Loconav.
 *
 * API wrapper for Loconav.
 */
class Loconav
{
    /**
     * Singleton instance of the Loconav class.
     */
    protected static ?Loconav $instance = null;

    /**
     * The adapter being used to make API calls on.
     */
    protected static ?LoconavAdapter $adapter = null;

    /**
     * The resolvable Loconav resource.
     */
    protected ?string $resolvable = null;

    /**
     * Determines if should resolve to a collection of resources.
     */
    protected bool $shouldResolveCollection = false;

    /**
     * @var string the access token for authentication
     */
    protected ?string $authToken;

    /**
     * @var string the access token for authentication
     */
    protected ?string $adminToken;

    /**
     * @var string the access token for authentication
     */
    protected ?string $userId;

    /**
     * @var string the base URL for the Loconav API
     */
    protected string $baseUrl = 'https://marketplace.loconav.com';

    /**
     * @var string the namespace for the Loconav API
     */
    protected string $namespace = 'api/v1';

    /**
     * Loconav constructor.
     *
     * @param array $options optional configuration settings including 'access_token' and 'base_url'
     */
    public function __construct(array $options = [])
    {
        $this->authToken = data_get($options, 'auth_token', config('loconav.auth_token'));
        $this->adminToken = data_get($options, 'admin_token', config('loconav.admin_token'));
        $this->userId = data_get($options, 'user_id', config('loconav.user_id'));
        $this->baseUrl = data_get($options, 'base_url', config('loconav.base_url'));
    }

    public function setBaseUrl(string $url): self
    {
        $this->baseUrl = $url;
        return $this;
    }

    public function setNamespace(string $namespace): self
    {
        $this->namespace = $namespace;
        return $this;
    }

    protected function getBaseUrl()
    {
        $url = $this->baseUrl;
        $url = rtrim($url, '/');
        $url = $url . '/' . rtrim($this->namespace, '/');

        return $url;
    }

    /**
     * Returns a singleton instance of the Loconav class, optionally initialized with a resource.
     *
     * @param array       $options optional configuration options for the instance
     * @param string|null $adapter optional name of the adapter class to initialize
     *
     * @return Loconav the singleton instance of the Loconav class
     */
    public static function instance(array $options = [], $adapter = null): Loconav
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
    public static function use($adapter, array $options = []): \Fleetbase\Loconav\LoconavAdapter
    {
        static::$adapter = new $adapter($options);

        return static::$adapter;
    }

    /**
     * Set the Resource which should be resolved from the API response.
     *
     * @param bool $asCollection - If should resolve to a collection of Resources
     */
    public function setResolvable(string $resource, bool $asCollection = false): Loconav
    {
        $this->resolvable              = $resource;
        $this->shouldResolveCollection = $asCollection;

        return $this;
    }

    /**
     * Make a GET request to Loconav API.
     *
     * @param string $endpoint the API endpoint, if an array it will be treated as $params
     * @param array  $params   the query parameters
     *
     * @return array|LoconavResource the response data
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
     * Make a DELETE request to Loconav API.
     *
     * @param string $endpoint the API endpoint, if an array it will be treated as $params
     * @param array  $params   the query parameters
     *
     * @return array|LoconavResource the response data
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

        return $this->request('DELETE', $endpoint, $params);
    }

    /**
     * Make a POST request to Loconav API.
     *
     * @param string|array $endpoint the API endpoint, if an array it will be treated as $data
     * @param array        $data     the request payload
     *
     * @return array|LoconavResource the response data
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
     * Make a PATCH request to Loconav API.
     *
     * @param string|array $endpoint the API endpoint, if an array it will be treated as $data
     * @param array        $data     the request payload
     *
     * @return array|LoconavResource the response data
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
     * Make a PUT request to Loconav API.
     *
     * @param string|array $endpoint the API endpoint, if an array it will be treated as $data
     * @param array        $data     the request payload
     *
     * @return array|LoconavResource the response data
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
     * Make an HTTP request to Loconav API.
     *
     * @param string      $method   the HTTP method
     * @param string|null $endpoint the API endpoint
     * @param array       $data     the query parameters or request payload
     *
     * @return array|LoconavResource the response data
     *
     * @throws \Exception if the HTTP request fails
     */
    private function request(string $method, string $endpoint = null, array $data = [])
    {
        $url = $this->getBaseUrl();

        if (static::$adapter instanceof LoconavAdapter) {
            $url .= '/' . static::$adapter->endpoint($endpoint);
        } elseif (is_string($endpoint)) {
            $url .= '/' . $endpoint;
        }

        $headers = array_filter([
            'Admin-Authentication' => $this->adminToken,
            'User-Id' => $this->userId
        ]);

        // default `per_page` param to 100
        if ($method === 'GET') {
            $data['per_page'] = 100;
        }

        if (empty($data)) {
            $response = Http::withHeaders($headers)->send($method, $url);
        } else {
            $response = Http::withHeaders($headers)->{$method}($url, $data);
        }

        if ($response->successful()) {
            $json = $response->json();

            if ($this->resolvable) {
                $responseData = data_get($json, 'data', []);

                if (is_array($responseData)) {
                    $result = array_values($responseData);

                    if ($this->shouldResolveCollection) {
                        return collect($result)->map(function ($res) {
                            return new $this->resolvable(static::$adapter, $res);
                        });
                    }

                    return new $this->resolvable(static::$adapter, Arr::first($result));
                }
            }

            return static::getResponseUsingKey($json, 'data');
        }


        $json = $response->json();

        if (isset($json['error'])) {
            $reason = data_get($json, 'error', 'Loconav API Request failed.');
            $code   = data_get($json, 'status', $response->status());

            if (Utils::isJson($json['error'])) {
                $errorResponse = json_decode($json['error']);

                if (is_object($errorResponse)) {
                    $reason = data_get($errorResponse, 'error');

                    if (!$reason) {
                        $reason = data_get($errorResponse, 'message.error');
                    }
                }
            }
            
            throw new \Exception($reason, $code);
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
}

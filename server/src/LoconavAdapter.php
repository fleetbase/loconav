<?php

namespace Fleetbase\Loconav;

/**
 * Base class for all Loconav adapter classes.
 * Extends the Loconav class to provide resource-specific functionalities.
 */
class LoconavAdapter extends Loconav
{
    /**
     * The endpoint URL segment for the specific resource.
     */
    public string $endpoint = '';

    /**
     * Configuration options for the resource.
     */
    public array $options = [];

    /**
     * LoconavResource constructor.
     *
     * @param array $options optional configuration settings
     */
    public function __construct(array $options = [])
    {
        parent::__construct($options);

        $this->options  = $options;
        $this->endpoint = data_get($options, 'endpoint', $this->endpoint);
    }

    /**
     * Get the complete endpoint URL by appending optional segments.
     *
     * @param string|null $segments optional segments to append to the base endpoint
     *
     * @return string the complete endpoint URL
     */
    public function endpoint(string $segments = null)
    {
        $endpoint = $segments ? $this->endpoint . '/' . $segments : $this->endpoint;
        return rtrim($endpoint, '/');
    }

    /**
     * Set the endpoint for the LoconavAdapter.
     *
     * @return void
     */
    public function setEndpoint(?string $endpoint): LoconavAdapter
    {
        $this->endpoint = $endpoint;

        return $this;
    }
}

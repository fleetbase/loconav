<?php

namespace Fleetbase\Loconav;

use Fleetbase\FleetOps\Models\VehicleDevice;
use Fleetbase\Loconav\Support\Utils;
use Fleetbase\Support\NotificationRegistry;

/**
 * Class LoconavEventHandler.
 *
 * Handles events related to Loconav.
 */
class LoconavEventHandler
{
    /**
     * @var array list of events that this handler listens to
     */
    public static array $events;

    /**
     * Setup method to initialize the events.
     */
    public static function setup(): void
    {
        static::$events = [
            [
                'name'         => 'Speed Alarm',
                'description'  => 'Notification when vehicle speed alarm triggered',
                'package'      => 'flespi',
                'getEventName' => function (VehicleDevice $device) {
                    return $device->device_name . ' Speed Alarm Triggered!';
                },
                'getMessage' => function (VehicleDevice $device) {
                    return $device->device_name . ' has triggered the speed alarm for ' . $device->vehicle->displayName;
                },
                'onEvent' => function (array $event) {
                    return (bool) Utils::getLoconavEventProperty($event, 'speed.alarm.status') === true;
                },
            ],
            [
                'name'         => 'Panic Alarm',
                'description'  => 'Notification when vehicle panic alarm triggered',
                'package'      => 'flespi',
                'getEventName' => function (VehicleDevice $device) {
                    return $device->device_name . ' Panic Alarm Triggered!';
                },
                'getMessage' => function (VehicleDevice $device) {
                    return $device->device_name . ' has triggered the panic alarm for ' . $device->vehicle->displayName;
                },
                'onEvent' => function (array $event) {
                    return (bool) Utils::getLoconavEventProperty($event, 'alarm.event') === true;
                },
            ],
            [
                'name'         => 'Harsh Driving Warning',
                'description'  => 'Notification when vehicle device has detected harsh driving',
                'package'      => 'flespi',
                'getEventName' => function (VehicleDevice $device) {
                    return $device->device_name . ' Detected Harsh Driving';
                },
                'getMessage' => function (VehicleDevice $device, $event) {
                    $harshAcceleration = (bool) Utils::getLoconavEventProperty($event, 'harsh.acceleration.event');
                    $harshBraking      = (bool) Utils::getLoconavEventProperty($event, 'harsh.braking.event');
                    $harshCornering    = (bool) Utils::getLoconavEventProperty($event, 'harsh.cornering.event');
                    $message           = [$device->device_name . ' has detected harsh driving for ' . $device->vehicle->displayName . '.'];

                    if ($harshAcceleration) {
                        $message[] = $device->vehicle->displayName . ' has accelerated harshly.';
                    }

                    if ($harshBraking) {
                        $message[] = $device->vehicle->displayName . ' has braked harshly.';
                    }

                    if ($harshCornering) {
                        $message[] = $device->vehicle->displayName . ' has turned a corner harshly.';
                    }

                    return implode("\n", $message);
                },
                'onEvent' => function (array $event) {
                    $harshAcceleration = (bool) Utils::getLoconavEventProperty($event, 'harsh.acceleration.event');
                    $harshBraking      = (bool) Utils::getLoconavEventProperty($event, 'harsh.braking.event');
                    $harshCornering    = (bool) Utils::getLoconavEventProperty($event, 'harsh.cornering.event');

                    return $harshAcceleration || $harshBraking || $harshCornering;
                },
            ],
            [
                'name'         => 'Position Reported',
                'description'  => 'Notification when vehicle position has changed',
                'package'      => 'flespi',
                'getEventName' => function (VehicleDevice $device) {
                    return $device->device_name . ' Reported Vehicle Position';
                },
                'getMessage' => function (VehicleDevice $device) {
                    return $device->device_name . ' has reported a new position for the vehicle ' . $device->vehicle->displayName;
                },
                'onEvent' => function (array $event) {
                    $latitude  = Utils::getLoconavEventProperty($event, 'position.latitude');
                    $longitude = Utils::getLoconavEventProperty($event, 'position.longitude');

                    return $latitude && $longitude;
                },
            ],
        ];
    }

    /**
     * Registers the events as notifications.
     */
    public static function registerEventsAsNotifications(): void
    {
        foreach (static::$events as $eventDefinition) {
            NotificationRegistry::register(\Fleetbase\Loconav\Notifications\LoconavEventNotification::class, $eventDefinition);
        }
    }
}

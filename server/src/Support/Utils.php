<?php

namespace Fleetbase\Loconav\Support;

use Fleetbase\FleetOps\Support\Utils as SupportUtils;

class Utils extends SupportUtils
{
    /**
     * Retrieves a specified property from the given Loconav event array safely.
     *
     * This method checks if the given $event is an array and the given $property is a string
     * before attempting to access the property within the array. If the property exists, its value
     * is returned. Otherwise, the provided $defaultValue is returned.
     *
     * @param array       $event        the Loconav event array from which to retrieve the property
     * @param string|null $property     the property to retrieve from the event array
     * @param mixed|null  $defaultValue the value to return if the property does not exist or the inputs are invalid
     *
     * @return mixed the value of the specified property if it exists and is valid, or $defaultValue otherwise
     */
    public static function getLoconavEventProperty($event, ?string $property, $defaultValue = null)
    {
        if (!is_array($event) && !is_object($event)) {
            return $defaultValue;
        }

        if (!is_string($property)) {
            return $defaultValue;
        }

        if (isset($event[$property])) {
            return $event[$property];
        }

        // check if object
        if (is_object($event) && property_exists($event, $property)) {
            return $event->{$property};
        }

        return $defaultValue;
    }

    public static function getLoconavEventPropertyAsString($event, $property)
    {
        $value = static::getLoconavEventProperty($event, $property);

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }

        /**
     * Dump and die's a formatted SQL string.
     *
     * @return string
     */
    public static function sqlDump($sql, $die = true, $withoutBinding = false)
    {
        if (is_object($sql) && $withoutBinding === false) {
            $sql = static::queryBuilderToString($sql);
        } elseif (is_object($sql)) {
            $sql = $sql->toSql();
        }

        $sql = \SqlFormatter::format($sql);
        if ($die) {
            exit($sql);
        } else {
            echo $sql;
        }
    }
}

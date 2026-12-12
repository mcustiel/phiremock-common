<?php

/**
 * This file is part of Phiremock.
 *
 * Phiremock is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Phiremock is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Phiremock.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace Mcustiel\Phiremock\Domain\Condition\Matchers;

use Mcustiel\Phiremock\Common\Utils\ArraysHelper;
use Mcustiel\Phiremock\Domain\Condition\Json;
use Mcustiel\Phiremock\Domain\Condition\MatchersEnum;

class JsonContains extends Matcher
{
    /** @var array|object */
    private $configuredValue;

    public function __construct(Json $json)
    {
        parent::__construct($json);
        $this->configuredValue = $json->getJsonValue();
    }

    public function matches($value): bool
    {
        if (\is_string($value)) {
            $requestValue = $this->decodeJson($value);
        } elseif (\is_array($value)) {
            $requestValue = $this->normalizeJsonContainers($value);
        } else {
            return false;
        }

        if (!\is_array($requestValue) && !\is_object($requestValue)) {
            return false;
        }

        return $this->contains($this->configuredValue, $requestValue);
    }

    public function getName(): string
    {
        return MatchersEnum::JSON_CONTAINS;
    }

    /**
     * @return null|array|object
     */
    private function decodeJson(string $value)
    {
        $decodedValue = json_decode($value);
        if (\JSON_ERROR_NONE !== json_last_error() || (!\is_array($decodedValue) && !\is_object($decodedValue))) {
            return null;
        }

        return $decodedValue;
    }

    /**
     * Direct array callers have no JSON container information, so treat associative
     * PHP arrays as JSON objects and list arrays as JSON arrays.
     *
     * @param mixed $value
     *
     * @return mixed
     */
    private function normalizeJsonContainers($value)
    {
        if (!\is_array($value)) {
            return $value;
        }

        if (!ArraysHelper::isAssociative($value)) {
            return array_map([$this, 'normalizeJsonContainers'], $value);
        }

        $normalized = new \stdClass();
        foreach ($value as $key => $item) {
            $normalized->{$key} = $this->normalizeJsonContainers($item);
        }

        return $normalized;
    }

    /**
     * @param mixed $configuredValue
     * @param mixed $requestValue
     */
    private function contains($configuredValue, $requestValue): bool
    {
        if ($configuredValue instanceof \stdClass) {
            if (!$requestValue instanceof \stdClass) {
                return false;
            }
            foreach (get_object_vars($configuredValue) as $key => $value) {
                if (!property_exists($requestValue, $key)) {
                    return false;
                }
                if (!$this->contains($value, $requestValue->{$key})) {
                    return false;
                }
            }

            return true;
        }

        if (\is_array($configuredValue)) {
            if (!\is_array($requestValue)) {
                return false;
            }
            foreach ($configuredValue as $key => $value) {
                if (!\array_key_exists($key, $requestValue)) {
                    return false;
                }
                if (!$this->contains($value, $requestValue[$key])) {
                    return false;
                }
            }

            return true;
        }

        return $configuredValue === $requestValue;
    }
}

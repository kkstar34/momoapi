<?php
/**
 * User: Kouyate Karim
 * Date: 15/12/2020
 */

namespace Kouyatekarim\Momoapi\Traits;

use Kouyatekarim\Momoapi\Responses\ApiKey;
use Kouyatekarim\Momoapi\Responses\ApiUser;

/**
 * Création de l'utilisateur API et de sa clé (sandbox uniquement)
 * @package Kouyatekarim\Momoapi\Traits
 */
trait SandboxUserProvisioning
{
    /**
     * Create an api user
     *
     * @return int code HTTP (201 si créé)
     * @throws \Kouyatekarim\Momoapi\Exceptions\MomoException
     */
    public function createApiUser()
    {
        $response = $this->send(\HTTP_Request2::METHOD_POST, $this->getBaseUrl() . self::API_USER_URI, [
            'X-Reference-Id' => $this->xReferenceId,
            'Content-Type' => 'application/json',
            'Ocp-Apim-Subscription-Key' => $this->subscriptionKey,
        ], [
            'providerCallbackHost' => $this->callbackHost,
        ]);

        return $response->getStatus();
    }

    /**
     * Get api user details
     *
     * @return ApiUser
     * @throws \Kouyatekarim\Momoapi\Exceptions\MomoException
     */
    public function getApiUser()
    {
        $response = $this->send(
            \HTTP_Request2::METHOD_GET,
            $this->getBaseUrl() . self::API_USER_URI . "/" . $this->xReferenceId,
            ['Ocp-Apim-Subscription-Key' => $this->subscriptionKey]
        );

        return ApiUser::create(json_decode($response->getBody(), true));
    }

    /**
     * Create api key
     *
     * @return ApiKey
     * @throws \Kouyatekarim\Momoapi\Exceptions\MomoException
     */
    public function createApiKey()
    {
        $response = $this->send(
            \HTTP_Request2::METHOD_POST,
            $this->getBaseUrl() . self::API_USER_URI . "/" . $this->xReferenceId . "/apikey",
            ['Ocp-Apim-Subscription-Key' => $this->subscriptionKey]
        );

        return ApiKey::create(json_decode($response->getBody(), true));
    }
}
